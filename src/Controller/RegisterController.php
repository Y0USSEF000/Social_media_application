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



            if ($imageFile) {

                $newFilename = $imageFile->getClientOriginalName(); 

                $user->setImage($newFilename);
                } else {
                $user->setImage(null);
                }


            $hashedPassword = $passwordHasher->hashPassword($user, $password);
            $user->setPassword($hashedPassword);

            $entityManager->persist($user);
            $entityManager->flush();

            return $this->redirectToRoute('app_user');
        }
    //       $session = $request->getSession();
    //      $userId = $session->get('user_id');
        
    // if($userId){

    //     return $this->redirectToRoute('app_page1');

    // } else {

    //     return $this->redirectToRoute('app_user');
    //     return $this->redirectToRoute('app_register');
    //     return $this->redirectToRoute('dashboard');


    // }

        return $this->render('register/index.html.twig');
    }
}
