<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\SecureUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class RegisterController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        SecureUploader $uploader,
    ): Response {
        if ($request->isMethod('POST')) {
            $name = trim((string) $request->request->get('name', ''));
            $email = strtolower(trim((string) $request->request->get('email', '')));
            $phone = preg_replace('/[^\d+]/', '', (string) $request->request->get('phonenumber', ''));
            $age = (int) $request->request->get('age');
            $password = (string) $request->request->get('password', '');

            $error = null;
            if (!$this->isCsrfTokenValid('authenticate', (string) $request->request->get('_csrf_token'))) {
                $error = 'Your session expired. Please try again.';
            } elseif ($name === '' || $email === '' || $phone === '' || !$age || $password === '') {
                $error = 'All fields are required.';
            } elseif (mb_strlen($name) > 100) {
                $error = 'Name is too long.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } elseif (!preg_match('/^\+?\d{6,15}$/', $phone)) {
                $error = 'Please enter a valid phone number.';
            } elseif ($age < 13 || $age > 120) {
                $error = 'Please enter a valid age.';
            } elseif (mb_strlen($password) < ForgetPasswordController::MIN_PASSWORD_LENGTH) {
                $error = 'Password must be at least ' . ForgetPasswordController::MIN_PASSWORD_LENGTH . ' characters.';
            } elseif ($entityManager->getRepository(User::class)->findOneBy(['email' => $email])) {
                $error = 'An account with this email already exists.';
            }

            if ($error) {
                $this->addFlash('error', $error);

                return $this->redirectToRoute('app_register');
            }

            $user = new User();
            $user->setName($name);
            $user->setEmail($email);
            $user->setPhonenumber($phone);
            $user->setAge($age);

            $image = $uploader->upload($request->files->get('image'), $this->getParameter('profile_images_dir'));
            if ($image === false) {
                $this->addFlash('error', 'Profile picture must be a JPG, PNG, GIF or WebP image under 5 MB.');

                return $this->redirectToRoute('app_register');
            }
            $user->setImage($image ?? 'user.jpg');

            // Passwords are hashed with Symfony's "auto" hasher (bcrypt/argon2id).
            $user->setPassword($passwordHasher->hashPassword($user, $password));

            $entityManager->persist($user);
            $entityManager->flush();

            return $this->redirectToRoute('app_user');
        }

        return $this->render('register/index.html.twig');
    }
}
