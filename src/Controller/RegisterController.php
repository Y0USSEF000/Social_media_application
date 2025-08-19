<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

class RegisterController extends AbstractController
{
    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        ParameterBagInterface $params
    ): Response {
        if ($request->isMethod('POST')) {
            $user = new User();

            $name = $request->request->get('name');
            $email = $request->request->get('email');
            $phone = $request->request->get('phonenumber');
            $age = $request->request->get('age');
            $password = $request->request->get('password');
            /** @var UploadedFile $imageFile */
            $imageFile = $request->files->get('image');

            if (!$email || !$name || !$phone || !$age || !$password) {
                $this->addFlash('error', 'All fields are required.');
                return $this->redirectToRoute('app_register');
            }

            $user->setName($name);
            $user->setEmail((string)$email);
            $user->setPhonenumber((int)$phone);
            $user->setAge((int)$age);
            $user->setImage((string)$imageFile);



 $imageFile = $request->files->get('image');

if ($imageFile) {
    $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);

    // Supprimer tous les caractères non alphanumériques et mettre en minuscule
    $safeFilename = preg_replace('/[^a-zA-Z0-9_-]/', '', strtolower($originalFilename));

    $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();

    try {
        $imageFile->move(
            $this->getParameter('profile_images_dir'),
            $newFilename
        );
    } catch (FileException $e) {
        $this->addFlash('error', 'Erreur lors de l\'upload de l\'image.');
        $newFilename = 'user.jpg';
    }

    $user->setImage($newFilename);
} else {
    $user->setImage('user.jpg');
}


            $hashedPassword = $passwordHasher->hashPassword($user, $password);
            $user->setPassword($hashedPassword);

            $entityManager->persist($user);
            $entityManager->flush();

            return $this->redirectToRoute('app_user');
        }
          $session = $request->getSession();
         $userId = $session->get('user_id');
        
   

        return $this->render('register/index.html.twig');
    }
}
