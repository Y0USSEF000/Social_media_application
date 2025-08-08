<?php
namespace App\Controller;

use App\Entity\SocialLink;
use App\Repository\SocialLinkRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, Response, RedirectResponse};
use Symfony\Component\Routing\Annotation\Route;

class ConnexionController extends AbstractController
{
    #[Route('/connexion', name: 'app_connexion')]
    public function index(Request $request, EntityManagerInterface $em, SocialLinkRepository $repo): Response
    {
        $session = $request->getSession();
        $user = $session->get('user_id');

        if ($request->isMethod('POST')) {
            $app = $request->request->get('application');
            $link = $request->request->get('link');

            $social = new SocialLink();
            $social->setApplication($app);
            $social->setLink($link);
            $social->setUser($user);

            $em->persist($social);
            $em->flush();

            return $this->redirectToRoute('app_connexion');
        }

        $socialLinks = $repo->findBy(['user' => $user]);

        return $this->render('connexion/index.html.twig', [
            'socialLinks' => $socialLinks,
        ]);
    }

    #[Route('/social/delete/{id}', name: 'delete_social')]
    public function delete(SocialLink $link, EntityManagerInterface $em): RedirectResponse
    {
        $em->remove($link);
        $em->flush();
        return $this->redirectToRoute('app_connexion');
    }
}
