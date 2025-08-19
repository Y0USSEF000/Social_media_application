<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class UserController extends AbstractController
{
    private $entityManager;
    private $passwordHasher;

    public function __construct(EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher)
    {
        $this->entityManager = $entityManager;
        $this->passwordHasher = $passwordHasher;
    }

    #[Route('/login', name: 'app_user', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $error = '';
        $email = '';

        if ($request->isMethod('POST')) {
            $email = $request->request->get('email');
            $password = $request->request->get('password');

            $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);

            if (!$user) {
                $error = 'Email or password is incorrect.';
            } else {
                if ($this->passwordHasher->isPasswordValid($user, $password)) {
                    $session = $request->getSession();
                    $session->set('user_name', $user->getName());
                    $session->set('user_email', $user->getEmail());
                    $session->set('user_image', $user->getImage());
                    $session->set('user_phonenumber', $user->getPhonenumber());
                    $session->set('user_id', $user->getId());
                    $session->set('user_banner', $user->getBanner());
                    $session->set('user_role', $user->getRole());



                    return $this->redirectToRoute('app_page1');
                } else {
                    $error = 'Email or password is incorrect.';
                }

                   $session = $request->getSession();
                    $userId = $session->get('user_id');
        
     if($userId){

        return $this->redirectToRoute('app_page1');

    } else {

        return $this->redirectToRoute('app_user');
        return $this->redirectToRoute('app_register');
        return $this->redirectToRoute('dashboard');
        return $this->redirectToRoute('app_my_servers');



    }
                
            }
        }

      

        return $this->render('user/index.html.twig', [
            'email' => $email,
            'error' => $error,
            'activeLink' => 'login',
        ]);
    }


    #[Route('/logout', name: 'app_logout')]
    public function logout(): void
    {
    }
}




