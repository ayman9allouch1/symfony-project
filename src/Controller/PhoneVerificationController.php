<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\TwilioService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class PhoneVerificationController extends AbstractController
{
    private $twilioService;

    public function __construct(TwilioService $twilioService)
    {
        $this->twilioService = $twilioService;
    }
    #[Route('/verify/phone', name: 'app_verify_phone')]
    public function verifyPhone(Request $request, EntityManagerInterface $entityManager): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        if ($request->isMethod('POST')) {
            $submittedOtp = $request->request->get('otp');
            
            if ($user->getOtpCode() === $submittedOtp && $user->getOtpExpires() > new \DateTime()) {
                $user->setIsPhoneVerified(true);
                $user->setOtpCode(null);
                $user->setOtpExpires(null);
                
                $entityManager->persist($user);
                $entityManager->flush();

                $this->addFlash('success', 'Your phone number has been verified!');
                return $this->redirectToRoute('app_home');
            }

            $this->addFlash('error', 'Invalid or expired OTP code.');
        }

        return $this->render('verification/verify_phone.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/verify/phone/resend', name: 'app_resend_otp')]
    public function resendOtp(EntityManagerInterface $entityManager): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        // Generate new OTP
        $user->setOtpCode(sprintf('%06d', random_int(0, 999999)));
        $user->setOtpExpires(new \DateTime('+10 minutes'));
        
        $entityManager->persist($user);
        $entityManager->flush();

        // Send OTP via Twilio
        $sent = $this->twilioService->sendOTP($user->getPhoneNumber(), $user->getOtpCode());
        
        if (!$sent) {
            $this->addFlash('error', 'Failed to send OTP code. Please try again.');
            return $this->redirectToRoute('app_verify_phone');
        }

        $this->addFlash('success', 'A new verification code has been sent to your phone.');

        return $this->redirectToRoute('app_verify_phone');
    }
}
