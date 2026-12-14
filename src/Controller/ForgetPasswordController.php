<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class ForgetPasswordController extends AbstractController
{
    private const CODE_TTL_SECONDS = 600; // 10 minutes
    private const MAX_CODE_ATTEMPTS = 5;
    public const MIN_PASSWORD_LENGTH = 8;

    #[Route('/forgot-password', name: 'forget-password')]
    public function forgotPassword(Request $request, MailerInterface $mailer, EntityManagerInterface $em, LoggerInterface $logger): Response
    {
        $error = null;

        if ($request->isMethod('POST')) {
            $email = trim((string) $request->request->get('email', ''));
            $session = $request->getSession();
            $session->remove('reset_verified');

            $user = filter_var($email, FILTER_VALIDATE_EMAIL)
                ? $em->getRepository(User::class)->findOneBy(['email' => $email])
                : null;

            if ($user) {
                // 6-digit code from a secure random source. Only its hash is kept.
                $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

                $session->set('reset_code_hash', hash('sha256', $code));
                $session->set('reset_user', $user->getId());
                $session->set('reset_expires', time() + self::CODE_TTL_SECONDS);
                $session->set('reset_attempts', 0);

                $name = htmlspecialchars((string) $user->getName(), ENT_QUOTES);

                try {
                    $mailer->send((new Email())
                        ->from(new Address('noreply.mysocialapp@gmail.com', 'MySocialApp'))
                        ->to($user->getEmail())
                        ->subject('Your password reset code')
                        ->html("
                            <div style='font-family:Arial;padding:15px;background:#f9f9f9;color:#333;border-radius:10px'>
                                <h2 style='color:#7f00ff;'>Your Verification Code</h2>
                                <p>Hello {$name},</p>
                                <p>Your password reset code is:</p>
                                <div style='font-size:24px;font-weight:bold;color:#7f00ff;background:#eee;padding:10px;border-radius:8px;width:fit-content;margin:auto'>{$code}</div>
                                <p style='margin-top:10px;'>It expires in 10 minutes. If you didn't ask for this, ignore this email.</p>
                            </div>
                        "));
                } catch (TransportExceptionInterface $e) {
                    // Log the details, never show them to the visitor.
                    $logger->error('Password reset email failed', ['exception' => $e]);
                    $error = 'We could not send the email right now. Please try again later.';
                }
            } else {
                // Do not reveal whether an account exists for this email.
                $session->remove('reset_code_hash');
                $session->set('reset_expires', time() + self::CODE_TTL_SECONDS);
            }

            if (!$error) {
                $this->addFlash('success', 'If an account exists for this email, a code has been sent.');

                return $this->redirectToRoute('verify_code');
            }
        }

        return $this->render('forget_password/request.html.twig', [
            'error' => $error,
            'success' => null,
        ]);
    }

    #[Route('/forget-password/verify', name: 'verify_code')]
    public function verify(Request $request): Response
    {
        $session = $request->getSession();
        $error = null;

        if ($request->isMethod('POST')) {
            $input = preg_replace('/\D/', '', (string) $request->request->get('code', ''));
            $attempts = (int) $session->get('reset_attempts', 0) + 1;
            $session->set('reset_attempts', $attempts);
            $hash = $session->get('reset_code_hash');

            if (!$hash || time() > (int) $session->get('reset_expires', 0) || $attempts > self::MAX_CODE_ATTEMPTS) {
                $this->clearReset($session);
                $this->addFlash('error', 'The code expired or too many tries were made. Please ask for a new code.');

                return $this->redirectToRoute('forget-password');
            }

            if (hash_equals($hash, hash('sha256', $input))) {
                $session->remove('reset_code_hash');
                $session->set('reset_verified', true);

                return $this->redirectToRoute('reset_password');
            }

            $error = 'Incorrect code';
        }

        return $this->render('forget_password/verify.html.twig', [
            'error' => $error,
            'success' => null,
        ]);
    }

    #[Route('/forget-password/reset', name: 'reset_password')]
    public function reset(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $passwordHasher): Response
    {
        $session = $request->getSession();

        if (!$session->get('reset_verified') || !$session->get('reset_user') || time() > (int) $session->get('reset_expires', 0)) {
            $this->clearReset($session);

            return $this->redirectToRoute('forget-password');
        }

        $error = null;

        if ($request->isMethod('POST')) {
            $password = (string) $request->request->get('password', '');
            $confirm = (string) $request->request->get('confirm', '');

            if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
                $error = 'Password must be at least ' . self::MIN_PASSWORD_LENGTH . ' characters.';
            } elseif (!hash_equals($password, $confirm)) {
                $error = 'Passwords do not match';
            } else {
                $user = $em->getRepository(User::class)->find($session->get('reset_user'));
                if ($user) {
                    $user->setPassword($passwordHasher->hashPassword($user, $password));
                    $em->flush();
                }

                // Log out everywhere in this browser and start a fresh session.
                $session->invalidate();
                $this->addFlash('success', 'Password updated successfully!');

                return $this->redirectToRoute('app_user');
            }
        }

        return $this->render('forget_password/reset.html.twig', [
            'error' => $error,
        ]);
    }

    private function clearReset($session): void
    {
        foreach (['reset_code_hash', 'reset_user', 'reset_expires', 'reset_attempts', 'reset_verified'] as $key) {
            $session->remove($key);
        }
    }
}
