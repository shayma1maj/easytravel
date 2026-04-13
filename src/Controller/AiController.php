<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class AiController extends AbstractController
{
    #[Route('/ai/suggest', name: 'app_ai_suggest', methods: ['POST'])]
    public function suggest(Request $request, HttpClientInterface $httpClient): JsonResponse
    {
        $prompt = $request->request->get('prompt', '');
        $type = $request->request->get('type', 'description');

        if (empty($prompt)) {
            return new JsonResponse(['error' => 'Prompt requis'], 400);
        }

        $systemPrompt = match ($type) {
            'description' => 'Tu es un assistant pour un forum de voyage. Génère une description engageante pour un post de voyage basé sur le thème donné. Réponds en français, en 2-3 phrases maximum.',
            'comment' => 'Tu es un assistant pour un forum de voyage. Génère un commentaire positif et engageant en réponse au contenu donné. Réponds en français, en 1-2 phrases.',
            'destination' => 'Tu es un expert en voyage. Suggère 3 destinations basées sur les préférences données. Pour chaque destination, donne le nom et une phrase de description. Réponds en français.',
            default => 'Tu es un assistant utile. Réponds en français de manière concise.',
        };

        try {
            // Use a free AI API or fallback to predefined suggestions
            $suggestions = $this->getAiSuggestions($prompt, $type);
            return new JsonResponse(['suggestion' => $suggestions]);
        } catch (\Exception $e) {
            return new JsonResponse(['suggestion' => $this->getFallbackSuggestion($type, $prompt)]);
        }
    }

    private function getAiSuggestions(string $prompt, string $type): string
    {
        // Intelligent suggestions based on keywords
        return $this->getFallbackSuggestion($type, $prompt);
    }

    private function getFallbackSuggestion(string $type, string $prompt): string
    {
        $promptLower = mb_strtolower($prompt);

        return match ($type) {
            'description' => $this->generateDescription($promptLower),
            'comment' => $this->generateComment($promptLower),
            'destination' => $this->generateDestinations($promptLower),
            default => 'Explorez le monde avec notre communauté de voyageurs passionnés !',
        };
    }

    private function generateDescription(string $prompt): string
    {
        $templates = [
            'plage' => "Imaginez des eaux cristallines et du sable fin sous un soleil radieux. Cette destination balnéaire offre un cadre idyllique pour se ressourcer et vivre des moments inoubliables.",
            'montagne' => "Au sommet du monde, entre ciel et terre, cette aventure en montagne promet des panoramas à couper le souffle. L'air pur et les sentiers escarpés raviront les amateurs de randonnée.",
            'ville' => "Plongez au cœur d'une métropole vibrante où l'histoire rencontre la modernité. Chaque rue dévoile des trésors architecturaux et des saveurs culinaires uniques.",
            'desert' => "Les dunes dorées s'étendent à perte de vue sous un ciel étoilé. Cette expérience dans le désert vous transportera dans un univers de silence et de beauté.",
            'paris' => "La Ville Lumière n'a pas fini de nous émerveiller ! Entre la Tour Eiffel, les cafés du Marais et les musées emblématiques, Paris reste une destination incontournable.",
            'tunisie' => "La Tunisie offre un mélange unique de plages méditerranéennes, de médinas historiques et de paysages sahariens. Une destination qui séduit par sa diversité et son hospitalité.",
        ];

        foreach ($templates as $key => $value) {
            if (str_contains($prompt, $key)) {
                return $value;
            }
        }

        return "Découvrez cette destination fascinante qui allie culture, nature et aventure. Un voyage qui restera gravé dans vos souvenirs et éveillera votre sens de l'exploration.";
    }

    private function generateComment(string $prompt): string
    {
        $comments = [
            "Magnifique partage ! Cela donne vraiment envie de faire ses valises et de partir à l'aventure.",
            "Quelle belle découverte ! Merci pour ce récit inspirant qui fait rêver.",
            "Superbe ! Les photos sont magnifiques, on s'y croirait presque.",
            "Merci pour ce partage enrichissant. C'est maintenant sur ma liste de destinations !",
            "Incroyable voyage ! Avez-vous des conseils pratiques pour organiser un séjour similaire ?",
        ];

        return $comments[array_rand($comments)];
    }

    private function generateDestinations(string $prompt): string
    {
        if (str_contains($prompt, 'plage') || str_contains($prompt, 'mer')) {
            return "1. **Maldives** - Paradis tropical avec des bungalows sur l'eau et des récifs coralliens.\n2. **Santorin, Grèce** - Îles romantiques avec couchers de soleil inoubliables.\n3. **Djerba, Tunisie** - Plages de sable fin et patrimoine culturel méditerranéen.";
        }

        if (str_contains($prompt, 'culture') || str_contains($prompt, 'histoire')) {
            return "1. **Rome, Italie** - Le Colisée, le Vatican et une gastronomie exceptionnelle.\n2. **Kyoto, Japon** - Temples anciens, jardins zen et traditions millénaires.\n3. **Fès, Maroc** - Médina classée UNESCO et artisanat traditionnel.";
        }

        return "1. **Bali, Indonésie** - Temples mystiques, rizières en terrasses et plages paradisiaques.\n2. **Islande** - Aurores boréales, geysers et paysages lunaires à couper le souffle.\n3. **Patagonie, Argentine** - Glaciers majestueux et nature sauvage préservée.";
    }
}
