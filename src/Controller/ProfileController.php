<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'app_profile')]
    public function index(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $session = $request->getSession();
        $userId = $session->get('user_id');

        if (!$userId) {
            throw $this->createAccessDeniedException('You are not logged in.');
            return $this->redirectToRoute('app_user');
        }

        $user = $entityManager->getRepository(User::class)->find($userId);

        if (!$user) {
            throw $this->createNotFoundException('User not found');
        }

        if ($request->isMethod('POST')) {
            $newName = $request->request->get('user_name');
            if ($newName) {
                $user->setName($newName);
            }

            /** @var UploadedFile $imageFile */
            $imageFile = $request->files->get('profile_image');
            if ($imageFile) {
                $imageName = uniqid() . '.' . $imageFile->guessExtension();
                $imageFile->move($this->getParameter('profile_images_dir'), $imageName);
                $user->setImage($imageName);
            }

            /** @var UploadedFile $bannerFile */
            $bannerFile = $request->files->get('banner_image');
            if ($bannerFile) {
                $bannerName = uniqid() . '.' . $bannerFile->guessExtension();
                $bannerFile->move($this->getParameter('banner_images_dir'), $bannerName);
                $user->setBanner($bannerName);
            }

            $entityManager->persist($user);
            $entityManager->flush();

            // ✅ Update session values so dashboard sees the changes
            $session->set('user_name', $user->getName());
            $session->set('user_image', $user->getImage());
            $session->set('user_banner', $user->getBanner());

            $this->addFlash('success', 'Profile updated successfully.');
            return $this->redirectToRoute('app_profile');
        }

        return $this->render('profile/index.html.twig', [
            'user' => $user,
        ]);
    }
}
