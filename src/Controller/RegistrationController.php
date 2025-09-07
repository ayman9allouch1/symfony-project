<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Security\EmailVerifier;
use App\Service\TwilioService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;

class RegistrationController extends AbstractController
{
    private $emailVerifier;
    private $twilioService;

    public function __construct(EmailVerifier $emailVerifier, TwilioService $twilioService)
    {
        $this->emailVerifier = $emailVerifier;
        $this->twilioService = $twilioService;
    }

    #[Route('/register', name: 'app_register')]
    public function register(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager): Response
    {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Store user data in session
            $session = $request->getSession();
            $session->set('temp_user_data', [
                'email' => $form->get('email')->getData(),
                'firstName' => $form->get('firstName')->getData(),
                'lastName' => $form->get('lastName')->getData(),
                'phoneNumber' => $form->get('phoneNumber')->getData(),
                'plainPassword' => $form->get('plainPassword')->getData()
            ]);

            // Generate and store OTP
            $otp = sprintf('%06d', random_int(0, 999999));
            $session->set('registration_otp', [
                'code' => $otp,
                'expires' => (new \DateTime('+10 minutes'))->format('Y-m-d H:i:s')
            ]);

            // Get the phone number and format it
            $phoneNumber = $form->get('phoneNumber')->getData();
            if (!str_starts_with($phoneNumber, '+')) {
                $phoneNumber = '+' . preg_replace('/[^0-9]/', '', $phoneNumber);
            }

            // Log the attempt
            error_log("Registration attempt with phone: " . $phoneNumber);

            // Send OTP via Twilio
            try {
                $sent = $this->twilioService->sendOTP($phoneNumber, $otp);
                if (!$sent) {
                    error_log("Failed to send OTP to: " . $phoneNumber);
                    $error = $this->twilioService->getLastError();
                    if (str_contains($error, 'not a verified')) {
                        $this->addFlash('error', 'This phone number is not verified in your Twilio account. Please verify it at: https://console.twilio.com/us1/develop/phone-numbers/manage/verified');
                    } else {
                        $this->addFlash('error', 'Twilio Error: ' . $error);
                    }
                    return $this->redirectToRoute('app_register');
                }
            } catch (\Exception $e) {
                error_log("Exception while sending OTP: " . $e->getMessage());
                $this->addFlash('error', 'Error: ' . $e->getMessage());
                return $this->redirectToRoute('app_register');
            }

            $this->addFlash('info', 'A verification code has been sent to your phone. Please enter it below.');
            return $this->redirectToRoute('app_verify_registration');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form->createView(),
        ]);
    }

    #[Route('/register/verify', name: 'app_verify_registration')]
    public function verifyRegistration(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager): Response
    {
        $session = $request->getSession();
        $userData = $session->get('temp_user_data');
        $otpData = $session->get('registration_otp');

        if (!$userData || !$otpData) {
            return $this->redirectToRoute('app_register');
        }

        if ($request->isMethod('POST')) {
            $submittedOtp = $request->request->get('otp');
            $expiryTime = new \DateTime($otpData['expires']);

            if ($submittedOtp === $otpData['code'] && $expiryTime > new \DateTime()) {
                // Create and persist the user
                $user = new User();
                $user->setEmail($userData['email']);
                $user->setFirstName($userData['firstName']);
                $user->setLastName($userData['lastName']);
                $user->setPhoneNumber($userData['phoneNumber']);
                $user->setPassword(
                    $userPasswordHasher->hashPassword($user, $userData['plainPassword'])
                );
                $user->setIsPhoneVerified(true);

                $entityManager->persist($user);
                $entityManager->flush();

                // Clear session data
                $session->remove('temp_user_data');
                $session->remove('registration_otp');

                $this->addFlash('success', 'Phone number verified and registration completed successfully! Please login to continue.');
                return $this->redirectToRoute('app_login');
            }

            $this->addFlash('error', 'Invalid or expired verification code. Please try again.');
        }

        return $this->render('registration/verify.html.twig', [
            'phoneNumber' => $userData['phoneNumber']
        ]);
    }
}
