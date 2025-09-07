<?php

namespace App\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Process\Process;
use Symfony\Component\Console\Input\InputOption;

class StripeWebhookTestCommand extends Command
{
    protected static $defaultName = 'app:stripe:test-webhook';
    protected static $defaultDescription = 'Test Stripe webhook locally using Stripe CLI';
    
    protected function configure(): void
    {
        $this
            ->addOption('forward-to', null, InputOption::VALUE_OPTIONAL, 'The URL to forward webhook events to', 'http://localhost:8000/webhook/stripe')
            ->addOption('events', null, InputOption::VALUE_OPTIONAL | InputOption::VALUE_IS_ARRAY, 'Events to listen for', ['checkout.session.completed'])
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        // Check if Stripe CLI is installed
        $process = new Process(['which', 'stripe']);
        $process->run();
        
        if (!$process->isSuccessful()) {
            $io->error('Stripe CLI is not installed. Please install it from: https://stripe.com/docs/stripe-cli');
            return Command::FAILURE;
        }
        
        $forwardTo = $input->getOption('forward-to');
        $events = $input->getOption('events');
        
        $io->title('Stripe Webhook Tester');
        $io->text([
            'Starting Stripe webhook listener...',
            sprintf('Forwarding to: %s', $forwardTo),
            sprintf('Listening for events: %s', implode(', ', $events)),
            '',
            'Make sure your local server is running and accessible from the internet (consider using ngrok)',
            'Press Ctrl+C to stop the webhook listener',
            '',
        ]);
        
        // Build the Stripe CLI command
        $command = [
            'stripe',
            'listen',
            '--forward-to',
            $forwardTo,
        ];
        
        // Add events to listen for
        foreach ($events as $event) {
            $command[] = '--events';
            $command[] = $event;
        }
        
        // Start the process
        $process = new Process($command);
        $process->setTimeout(null);
        $process->setTty(Process::isTtySupported());
        
        try {
            $process->mustRun(function ($type, $buffer) use ($io) {
                if (Process::ERR === $type) {
                    $io->error($buffer);
                } else {
                    $io->write($buffer);
                }
            });
        } catch (\Exception $e) {
            $io->error(sprintf('Error: %s', $e->getMessage()));
            return Command::FAILURE;
        }
        
        return Command::SUCCESS;
    }
}
