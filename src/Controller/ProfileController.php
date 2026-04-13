<?php

namespace App\Controller;

use App\Entity\Reaction;
use App\Form\ProfileType;
use App\Repository\CommentRepository;
use App\Repository\PostRepository;
use App\Repository\ReactionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/profile')]
class ProfileController extends AbstractController
{
    #[Route('', name: 'app_profile')]
    public function index(
        PostRepository $postRepo,
        ReactionRepository $reactionRepo,
        CommentRepository $commentRepo
    ): Response {
        $user = $this->getUser();

        $posts = $postRepo->findByUser($user);
        $postCount = $postRepo->getPostCountByUser($user);
        $totalLikes = $postRepo->getTotalLikesReceived($user);
        $totalReactions = $reactionRepo->getTotalReactionsForUser($user);
        $totalComments = $commentRepo->getTotalCommentsForUser($user);
        $postsPerMonth = $postRepo->getPostsPerMonth($user);
        $reactionBreakdown = $reactionRepo->getReactionBreakdownForUser($user);

        return $this->render('profile/index.html.twig', [
            'user' => $user,
            'posts' => $posts,
            'postCount' => $postCount,
            'totalLikes' => $totalLikes,
            'totalReactions' => $totalReactions,
            'totalComments' => $totalComments,
            'postsPerMonth' => $postsPerMonth,
            'reactionBreakdown' => $reactionBreakdown,
            'reactionTypes' => Reaction::TYPES,
        ]);
    }

    #[Route('/edit', name: 'app_profile_edit')]
    public function edit(
        Request $request,
        EntityManagerInterface $em,
        SluggerInterface $slugger
    ): Response {
        $user = $this->getUser();
        $form = $this->createForm(ProfileType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $photoFile = $form->get('profilePhoto')->getData();
            if ($photoFile) {
                $originalFilename = pathinfo($photoFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename . '-' . uniqid() . '.' . $photoFile->guessExtension();

                try {
                    $photoFile->move($this->getParameter('profiles_directory'), $newFilename);
                    if ($user->getProfilePhotoPath()) {
                        $oldFile = $this->getParameter('profiles_directory') . '/' . $user->getProfilePhotoPath();
                        if (file_exists($oldFile)) {
                            unlink($oldFile);
                        }
                    }
                    $user->setProfilePhotoPath($newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors du téléchargement de la photo.');
                }
            }

            $em->flush();
            $this->addFlash('success', 'Profil mis à jour !');
            return $this->redirectToRoute('app_profile');
        }

        return $this->render('profile/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
