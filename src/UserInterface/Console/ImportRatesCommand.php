<?php

declare(strict_types=1);

namespace App\UserInterface\Console;

use App\Application\ExchangeRate\ImportRates\ImportRatesCommand as ImportCommand;
use App\Application\ExchangeRate\ImportRates\ImportRatesHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:import-rates',
    description: 'Импорт котировок валют ECB в БД',
)]
class ImportRatesCommand extends Command
{
    public function __construct(
        private readonly ImportRatesHandler $handler,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('date', null, InputOption::VALUE_REQUIRED, 'Дата для импорта исторических данных (Y-m-d, например 2024-01-15)')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Не записывать в БД, только загрузить и показать количество записей');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dateOption = $input->getOption('date');
        $dryRun = (bool) $input->getOption('dry-run');

        $date = null;
        if (null !== $dateOption) {
            $date = \DateTimeImmutable::createFromFormat('Y-m-d', $dateOption);
            if (false === $date) {
                $io->error(sprintf('Неверный формат даты: %s. Ожидается Y-m-d.', $dateOption));

                return Command::FAILURE;
            }
        }

        if ($dryRun) {
            $io->note('Режим dry-run: данные не будут сохранены в БД.');
        }

        $io->info('Загрузка котировок ECB...');
        $progressBar = new ProgressBar($output);
        $progressBar->setFormat(' %current%/%max% [%bar%] %elapsed:6s%');
        $progressBar->start(1);

        $command = ImportCommand::create($date, $dryRun);

        $result = $this->handler->handle($command, function (int $current, int $total) use ($progressBar): void {
            if ($progressBar->getMaxSteps() !== $total) {
                $progressBar->setMaxSteps($total);
            }
            $progressBar->setProgress($current);
        });

        $progressBar->finish();
        $output->writeln('');

        if ($result->hasErrors()) {
            foreach ($result->errors as $message) {
                $io->error($message);
            }

            return Command::FAILURE;
        }

        $io->success([
            sprintf('Добавлено записей: %d', $result->added),
            sprintf('Обновлено записей: %d', $result->updated),
        ]);

        return Command::SUCCESS;
    }
}
