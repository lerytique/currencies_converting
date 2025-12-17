<?php

namespace App\Command;

use App\Service\CurrencyApiService;
use DateTime;
use Exception;
use GuzzleHttp\Exception\GuzzleException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:update-exchange-rates',
    description: 'Update exchange rates from freecurrencyapi.com'
)]
class UpdateExchangeRatesCommand extends Command
{
    private CurrencyApiService $currencyApiService;

    public function __construct(CurrencyApiService $currencyApiService)
    {
        parent::__construct();
        $this->currencyApiService = $currencyApiService;
    }

    protected function configure(): void
    {
        $this
            ->addOption('date', 'd', InputOption::VALUE_OPTIONAL, 'Date for exchange rates (Y-m-d format)', null);
    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     * @return int
     * @throws GuzzleException
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $date = null;
        $dateOption = $input->getOption('date');
        if ($dateOption !== null) {
            $date = DateTime::createFromFormat('Y-m-d', $dateOption);
            if ($date === false) {
                $io->error('Invalid date format. Use Y-m-d format (e.g., 2024-01-15)');
                return Command::FAILURE;
            }
        }

        $io->info('Starting exchange rates update...');

        try {
            $updatedCount = $this->currencyApiService->updateExchangeRates($date);
            $io->success("Successfully updated $updatedCount exchange rates");
            return Command::SUCCESS;
        } catch (Exception $e) {
            $io->error('Failed to update exchange rates: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}

