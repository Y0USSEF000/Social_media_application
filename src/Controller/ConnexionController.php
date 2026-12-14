<?php

namespace App\Controller;

use App\Entity\SocialLink;
use App\Entity\User;
use App\Repository\SocialLinkRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response, RedirectResponse};
use Symfony\Component\Routing\Annotation\Route;

class ConnexionController extends AbstractController
{
    #[Route('/connexion', name: 'app_connexion', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        EntityManagerInterface $entityManager,
        SocialLinkRepository $repo
    ): Response {
        $session = $request->getSession();
        $userId = $session->get('user_id');

        if (!$userId) {
            return $this->redirectToRoute('app_user');
        }

        $user = $entityManager->getRepository(User::class)->find($userId);
        if (!$user) {
            throw $this->createNotFoundException('User not found.');
        }

        if ($request->isMethod('POST')) {
            $app = trim((string) $request->request->get('application', ''));
            $link = trim((string) $request->request->get('link', ''));

            if (empty($app)) {
                $this->addFlash('error', '⚠️ Please select an application.');
            } elseif (empty($link)) {
                $this->addFlash('error', '⚠️ The link cannot be empty.');
            } else {
                // ✅ Improved URL validation — accepts Instagram, TikTok, etc.
                $pattern = '/^https?:\/\/(?:www\.)?[a-zA-Z0-9._%+-]+(?:\/[^\s]*)?$/i';

                if (!preg_match($pattern, $link) || mb_strlen($link) > 255 || mb_strlen($app) > 50) {
                    $this->addFlash('error', '❌ Please enter a valid URL!');
                } else {
                    // Save or update link
                    $existing = $repo->findOneBy([
                        'user' => $user,
                        'application' => $app,
                    ]);

                    if ($existing) {
                        $existing->setLink($link);
                        $this->addFlash('info', 'ℹ️ Link updated successfully!');
                    } else {
                        $social = new SocialLink();
                        $social->setApplication($app);
                        $social->setLink($link);
                        $social->setUser($user);
                        $entityManager->persist($social);
                        $this->addFlash('success', '✅ Link added successfully!');
                    }

                    $entityManager->flush();
                    return $this->redirectToRoute('app_connexion');
                }
            }
        }

        $socialLinks = $repo->findBy(['user' => $user]);

        return $this->render('connexion/index.html.twig', [
            'socialLinks' => $socialLinks,
            'user' => $user,
        ]);
    }

    #[Route('/social/delete/{id}', name: 'delete_social', methods: ['POST'])]
    public function delete(SocialLink $link, EntityManagerInterface $entityManager, Request $request): RedirectResponse
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');

        if (!$userId || $link->getUser()?->getId() !== $userId
            || !$this->isCsrfTokenValid('delete_social_' . $link->getId(), (string) $request->request->get('_token'))) {
            $this->addFlash('error', '❌ You cannot delete this link.');
            return $this->redirectToRoute('app_connexion');
        }

        $entityManager->remove($link);
        $entityManager->flush();

        $this->addFlash('success', '✅ Link deleted successfully!');
        return $this->redirectToRoute('app_connexion');
    }
        #[Route('/logout/confirm', name: 'app_logout_confirm')]
    public function confirmedLogout(Request $request): Response
    {
        $session = $request->getSession();
        $session->clear();

        return $this->redirectToRoute('app_user');
    }
}
