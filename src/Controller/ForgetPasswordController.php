<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ForgetPasswordController extends AbstractController
{
    #[Route('/forgot-password', name: 'forget-password')]
    public function forgotPassword(Request $request, MailerInterface $mailer, EntityManagerInterface $em): Response
    {
        $error = null;
        $success = null;

        if ($request->isMethod('POST')) {
            $email = $request->request->get('email');

            // Check if user exists
            $user = $em->getRepository(User::class)->findOneBy(['email' => $email]);

            if (!$user) {
                $error = "No account found with this email";
            } else {
                // Generate 4-digit code
                $code = random_int(1000, 9999);

                // Save code & email in session
                $session = $request->getSession();
                $session->set('reset_code', $code);
                $session->set('reset_email', $email);
                $session->set('reset_user', $user->getId());

                // Send the email
                try {
                    $emailMessage = (new Email())
                        ->from(new Address('noreply.mysocialapp@gmail.com', 'MySocialApp'))
                        ->to($email)
                        ->subject('🔐 Your Password Reset Code')
                        ->html("
                            <div style='font-family:Arial;padding:15px;background:#f9f9f9;color:#333;border-radius:10px'>
                                <h2 style='color:#7f00ff;'>Your Verification Code</h2>
                                <p>Hello {$user->getName()},</p>
                                <p>Your password reset code is:</p>
                                <div style='font-size:24px;font-weight:bold;color:#7f00ff;background:#eee;padding:10px;border-radius:8px;width:fit-content;margin:auto'>{$code}</div>
                                <p style='margin-top:10px;'>If you didn’t request a password reset, please ignore this email.</p>
                            </div>
                        ");

                    $mailer->send($emailMessage);

                    $success = 'Verification code sent to your email!';
                    return $this->redirectToRoute('verify_code');
                } catch (TransportExceptionInterface $e) {
                    $error = 'Failed to send email: ' . $e->getMessage();
                }
            }
        }

        return $this->render('forget_password/request.html.twig', [
            'error' => $error,
            'success' => $success,
        ]);
    }

    #[Route('/forget-password/verify', name: 'verify_code')]
    public function verify(Request $request): Response
    {
        $session = $request->getSession();
        $error = null;

        if ($request->isMethod('POST')) {
            $inputCode = $request->request->get('code');

            if ((int)$inputCode === (int)$session->get('reset_code')) {
                $session->set('verified', true);
                return $this->redirectToRoute('reset_password');
            } else {
                $error = "Incorrect code";
            }
        }

        return $this->render('forget_password/verify.html.twig', [
            'error' => $error,
                'success' => null, // add this

        ]);
    }

    #[Route('/forget-password/reset', name: 'reset_password')]
    public function reset(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $passwordHasher): Response
    {
        $session = $request->getSession();

        if (!$session->get('verified') || !$session->get('reset_user')) {
            return $this->redirectToRoute('forget-password');
        }

        $error = null;

        if ($request->isMethod('POST')) {
            $password = $request->request->get('password');
            $confirm = $request->request->get('confirm');

            if ($password !== $confirm) {
                $error = "Passwords do not match";
            } else {
                $user = $em->getRepository(User::class)->find($session->get('reset_user'));
                $hashed = $passwordHasher->hashPassword($user, $password);
                $user->setPassword($hashed);
                $em->flush();

                // Clear session
                $session->clear();

                $this->addFlash('success', 'Password updated successfully!');
                return $this->redirectToRoute('app_login');
            }
        }

        return $this->render('forget_password/reset.html.twig', [
            'error' => $error
        ]);
    }

    #[Route('/logout/confirm', name: 'app_logout_confirm')]
    public function confirmedLogout(Request $request): Response
    {
        $request->getSession()->clear();
        return $this->redirectToRoute('app_user');
    }
}
