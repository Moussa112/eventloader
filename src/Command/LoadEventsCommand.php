<?php

declare(strict_types=1);

namespace App\Command;

use App\Contract\EventLoaderInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:load-events',
    description: 'Starts the event loading process',
)]
final class LoadEventsCommand extends Command
{
    public function __construct(
        private readonly EventLoaderInterface $loader,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('<info>Starting event loader...</info>');

        $this->loader->run();

        return Command::SUCCESS;
    }
}
