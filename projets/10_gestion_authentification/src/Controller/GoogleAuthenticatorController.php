<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Employee;
use Doctrine\ORM\EntityManagerInterface;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Scheb\TwoFactorBundle\Security\TwoFactor\Provider\Google\GoogleAuthenticatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GoogleAuthenticatorController extends AbstractController
{
    #[Route('/ga/{id}/generate', name: 'ga_secret_generate', methods: ['POST'])]
    public function generate(Employee $employee, Request $request, GoogleAuthenticatorInterface $googleAuthenticator, EntityManagerInterface $em)
    {
        if ($this->isCsrfTokenValid('generate_secret_' . $employee->getId(), $request->request->get('_token'))) {
            $secret = $googleAuthenticator->generateSecret();
            $employee->setGoogleAuthenticatorSecret($secret);
            $em->flush();
        }
        return $this->redirectToRoute('app_employee_edit', ['id' => $employee->getId()]);
    }

    #[Route('/ga/{id}/qr', name: 'ga_qr_code')]
    public function displayGoogleAuthenticatorQrCode(Employee $employee, GoogleAuthenticatorInterface $googleAuthenticator): Response
    {
        if ($employee->getGoogleAuthenticatorSecret() === null) {
            $this->createNotFoundException();
        }

        return $this->displayQrCode($googleAuthenticator->getQRContent($employee));
    }

    private function displayQrCode(string $qrCodeContent): Response
    {
        $builder = new Builder(
            writer: new PngWriter(),
            writerOptions: [],
            data: $qrCodeContent,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 200,
            margin: 0,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        );
        $result = $builder->build();

        return new Response($result->getString(), 200, ['Content-Type' => 'image/png']);
    }
}
