<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class UserController extends AbstractController
{
    private const MAX_FAILED_ATTEMPTS = 5;
    private const LOCK_SECONDS = 900; // 15 minutes

    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private CacheItemPoolInterface $cache,
    ) {
    }

    #[Route('/login', name: 'app_user', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $session = $request->getSession();
        if ($session->get('user_id')) {
            return $this->redirectToRoute('app_page1');
        }

        $error = '';
        $email = '';

        if ($request->isMethod('POST')) {
            $email = trim((string) $request->request->get('email', ''));
            $password = (string) $request->request->get('password', '');

            if (!$this->isCsrfTokenValid('authenticate', (string) $request->request->get('_csrf_token'))) {
                $error = 'Your session expired. Please try again.';
            } elseif ($this->isLocked($request, $email)) {
                $error = 'Too many failed attempts. Please wait 15 minutes and try again.';
            } else {
                $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);

                if ($user && $this->passwordHasher->isPasswordValid($user, $password)) {
                    $this->clearFailures($request, $email);

                    // New session id after login, to block session fixation.
                    $session->migrate(true);
                    $session->set('user_name', $user->getName());
                    $session->set('user_email', $user->getEmail());
                    $session->set('user_image', $user->getImage());
                    $session->set('user_phonenumber', $user->getPhonenumber());
                    $session->set('user_id', $user->getId());
                    $session->set('user_banner', $user->getBanner());
                    $session->set('user_role', $user->getRole());

                    return $this->redirectToRoute('app_page1');
                }

                $this->recordFailure($request, $email);
                // Same message whether the email exists or not.
                $error = 'Email or password is incorrect.';
            }
        }

        return $this->render('user/index.html.twig', [
            'email' => $email,
            'error' => $error,
            'activeLink' => 'login',
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(Request $request): Response
    {
        $request->getSession()->invalidate();

        return $this->redirectToRoute('app_user');
    }

    private function cacheKey(Request $request, string $email): string
    {
        return 'login_fail_' . hash('sha256', strtolower($email) . '|' . $request->getClientIp());
    }

    private function isLocked(Request $request, string $email): bool
    {
        $item = $this->cache->getItem($this->cacheKey($request, $email));

        return $item->isHit() && (int) $item->get() >= self::MAX_FAILED_ATTEMPTS;
    }

    private function recordFailure(Request $request, string $email): void
    {
        $item = $this->cache->getItem($this->cacheKey($request, $email));
        $item->set(((int) ($item->isHit() ? $item->get() : 0)) + 1);
        $item->expiresAfter(self::LOCK_SECONDS);
        $this->cache->save($item);
    }

    private function clearFailures(Request $request, string $email): void
    {
        $this->cache->deleteItem($this->cacheKey($request, $email));
    }
}
