<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The QR code opens the website on the contact form. Its address never changes, so a printed copy
 * keeps working for every event.
 */
#[IsGranted('ROLE_ADMIN')]
final class QrCodeController extends AbstractController
{
    #[AdminRoute('/qr-code', name: 'qr_code', options: ['methods' => ['GET']])]
    public function index(Request $request): Response
    {
        return $this->render('admin/qr_code.html.twig', [
            'target' => $this->target(),
            'is_local' => \in_array($request->getHost(), ['localhost', '127.0.0.1', '[::1]'], true),
        ]);
    }

    #[AdminRoute('/qr-code/affiche', name: 'qr_code_poster', options: ['methods' => ['GET']])]
    public function poster(Request $request): Response
    {
        return $this->render('admin/qr_code_poster.html.twig', ['host' => $request->getHttpHost()]);
    }

    #[AdminRoute('/qr-code/image.{_format}', name: 'qr_code_image', options: ['methods' => ['GET'], 'requirements' => ['_format' => 'png|svg']])]
    public function image(Request $request, string $_format): Response
    {
        $result = (new Builder(
            writer: 'svg' === $_format ? new SvgWriter() : new PngWriter(),
            data: $this->target(),
            // Still readable when a print is slightly damaged or dirty.
            errorCorrectionLevel: ErrorCorrectionLevel::Quartile,
            size: 1600,
            // Scanners need a blank border of four modules around the code.
            margin: 200,
            foregroundColor: new Color(43, 7, 9),
        ))->build();

        return new Response($result->getString(), headers: [
            'Content-Type' => $result->getMimeType(),
            'Content-Disposition' => HeaderUtils::makeDisposition(
                $request->query->getBoolean('download') ? HeaderUtils::DISPOSITION_ATTACHMENT : HeaderUtils::DISPOSITION_INLINE,
                'qr-code-azza.'.$_format,
            ),
        ]);
    }

    private function target(): string
    {
        return $this->generateUrl('app_home', ['_fragment' => 'inscription'], UrlGeneratorInterface::ABSOLUTE_URL);
    }
}
