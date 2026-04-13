<?php

namespace App\Controller;

use App\Entity\Comment;
use App\Entity\Post;
use App\Entity\Reaction;
use App\Form\CommentType;
use App\Form\PostType;
use App\Repository\CommentRepository;
use App\Repository\PostRepository;
use App\Repository\ReactionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

class ForumController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        return $this->redirectToRoute('app_forum');
    }

    #[Route('/forum', name: 'app_forum')]
    public function forum(Request $request, PostRepository $postRepository): Response
    {
        $keyword = $request->query->get('keyword');
        $dateFrom = $request->query->get('date_from');
        $dateTo = $request->query->get('date_to');
        $minLikes = $request->query->get('min_likes');
        $sortBy = $request->query->get('sort', 'recent');

        $dateFromObj = $dateFrom ? new \DateTime($dateFrom) : null;
        $dateToObj = $dateTo ? new \DateTime($dateTo) : null;
        $minLikesInt = $minLikes ? (int) $minLikes : null;

        $posts = $postRepository->searchPosts($keyword, $dateFromObj, $dateToObj, $minLikesInt, $sortBy);

        $post = new Post();
        $form = $this->createForm(PostType::class, $post);

        return $this->render('forum/index.html.twig', [
            'posts' => $posts,
            'postForm' => $form->createView(),
            'keyword' => $keyword,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'min_likes' => $minLikes,
            'sort' => $sortBy,
            'reaction_types' => Reaction::TYPES,
        ]);
    }

    #[Route('/forum/post/new', name: 'app_post_new', methods: ['POST'])]
    public function newPost(
        Request $request,
        EntityManagerInterface $em,
        SluggerInterface $slugger
    ): Response {
        $post = new Post();
        $form = $this->createForm(PostType::class, $post);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $photoFile = $form->get('photoFile')->getData();
            if ($photoFile) {
                $originalFilename = pathinfo($photoFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $photoFile->guessExtension();

                try {
                    $photoFile->move(
                        $this->getParameter('posts_directory'),
                        $newFilename
                    );
                    $post->setCheminPhoto($newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors du téléchargement de l\'image.');
                    return $this->redirectToRoute('app_forum');
                }
            }

            $post->setAuteur($this->getUser());
            $em->persist($post);
            $em->flush();

            $this->addFlash('success', 'Publication créée avec succès !');
        } else {
            foreach ($form->getErrors(true) as $error) {
                $this->addFlash('error', $error->getMessage());
            }
        }

        return $this->redirectToRoute('app_forum');
    }

    #[Route('/forum/post/{id}/edit', name: 'app_post_edit')]
    public function editPost(
        Post $post,
        Request $request,
        EntityManagerInterface $em,
        SluggerInterface $slugger
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');
        if ($post->getAuteur() !== $this->getUser()->getUserIdentifier() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(PostType::class, $post, ['is_new' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $photoFile = $form->get('photoFile')->getData();
            if ($photoFile) {
                $originalFilename = pathinfo($photoFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $photoFile->guessExtension();

                try {
                    $photoFile->move($this->getParameter('posts_directory'), $newFilename);
                    if ($post->getCheminPhoto()) {
                        $oldFile = $this->getParameter('posts_directory') . '/' . $post->getCheminPhoto();
                        if (file_exists($oldFile)) {
                            unlink($oldFile);
                        }
                    }
                    $post->setCheminPhoto($newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors du téléchargement.');
                }
            }

            $em->flush();
            $this->addFlash('success', 'Publication modifiée !');
            return $this->redirectToRoute('app_forum');
        }

        return $this->render('forum/edit.html.twig', [
            'post' => $post,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/forum/post/{id}/delete', name: 'app_post_delete', methods: ['POST'])]
    public function deletePost(Post $post, Request $request, EntityManagerInterface $em): Response
    {
        if ($post->getAuteur() !== $this->getUser()->getUserIdentifier() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('delete' . $post->getId(), $request->request->get('_token'))) {
            if ($post->getCheminPhoto()) {
                $file = $this->getParameter('posts_directory') . '/' . $post->getCheminPhoto();
                if (file_exists($file)) {
                    unlink($file);
                }
            }
            $em->remove($post);
            $em->flush();
            $this->addFlash('success', 'Publication supprimée.');
        }

        return $this->redirectToRoute('app_forum');
    }

    #[Route('/forum/post/{id}/like', name: 'app_post_like', methods: ['POST'])]
    public function likePost(Post $post, EntityManagerInterface $em): JsonResponse
    {
        $post->incrementLikes();
        $em->flush();

        return new JsonResponse(['likes' => $post->getLikes()]);
    }

    #[Route('/forum/post/{id}/react', name: 'app_post_react', methods: ['POST'])]
    public function react(
        Post $post,
        Request $request,
        EntityManagerInterface $em,
        ReactionRepository $reactionRepo
    ): JsonResponse {
        $user = $this->getUser();
        $reactionType = $request->request->get('reaction_type');

        if (!array_key_exists($reactionType, Reaction::TYPES)) {
            return new JsonResponse(['error' => 'Type de réaction invalide'], 400);
        }

        $existing = $reactionRepo->findByPostAndUser($post, $user);

        if ($existing) {
            if ($existing->getReactionType() === $reactionType) {
                $em->remove($existing);
                $em->flush();
                return new JsonResponse([
                    'action' => 'removed',
                    'counts' => $reactionRepo->getReactionCountsForPost($post),
                    'total' => $post->getReactions()->count(),
                ]);
            }
            $existing->setReactionType($reactionType);
        } else {
            $reaction = new Reaction();
            $reaction->setPost($post);
            $reaction->setUser($user);
            $reaction->setReactionType($reactionType);
            $em->persist($reaction);
        }

        $em->flush();

        return new JsonResponse([
            'action' => 'added',
            'counts' => $reactionRepo->getReactionCountsForPost($post),
            'total' => $post->getReactions()->count(),
            'userReaction' => $reactionType,
        ]);
    }

    #[Route('/forum/post/{id}/comment', name: 'app_post_comment', methods: ['POST'])]
    public function addComment(
        Post $post,
        Request $request,
        EntityManagerInterface $em
    ): Response {
        $comment = new Comment();
        $form = $this->createForm(CommentType::class, $comment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $comment->setPost($post);
            $comment->setAuteur($this->getUser());
            $em->persist($comment);
            $em->flush();
            $this->addFlash('success', 'Commentaire ajouté !');
        }

        return $this->redirectToRoute('app_forum', ['_fragment' => 'post-' . $post->getId()]);
    }

    #[Route('/forum/comment/{id}/delete', name: 'app_comment_delete', methods: ['POST'])]
    public function deleteComment(Comment $comment, Request $request, EntityManagerInterface $em): Response
    {
        $postId = $comment->getPost()->getId();

        if ($comment->getAuteur() !== $this->getUser()->getUserIdentifier() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('delete_comment' . $comment->getId(), $request->request->get('_token'))) {
            $em->remove($comment);
            $em->flush();
            $this->addFlash('success', 'Commentaire supprimé.');
        }

        return $this->redirectToRoute('app_forum', ['_fragment' => 'post-' . $postId]);
    }

    #[Route('/forum/post/{id}', name: 'app_post_show')]
    public function showPost(Post $post, ReactionRepository $reactionRepo): Response
    {
        $userReaction = null;
        if ($this->getUser()) {
            $existing = $reactionRepo->findByPostAndUser($post, $this->getUser());
            $userReaction = $existing?->getReactionType();
        }

        $commentForm = $this->createForm(CommentType::class, new Comment());

        return $this->render('forum/show.html.twig', [
            'post' => $post,
            'userReaction' => $userReaction,
            'reactionCounts' => $reactionRepo->getReactionCountsForPost($post),
            'commentForm' => $commentForm->createView(),
            'reaction_types' => Reaction::TYPES,
        ]);
    }
}
