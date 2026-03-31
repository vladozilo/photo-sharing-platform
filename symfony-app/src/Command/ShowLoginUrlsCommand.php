<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\AuthTokenRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:login-urls',
    description: 'Show login URLs and tokens for all users (dev/test only)',
)]
class ShowLoginUrlsCommand extends Command
{
    public function __construct(
        private readonly AuthTokenRepository $authTokenRepository,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $tokens = $this->authTokenRepository->findAll();

        if (empty($tokens)) {
            $io->warning('No auth tokens found. Run doctrine:fixtures:load first.');
            return Command::FAILURE;
        }

        $rows = [];
        foreach ($tokens as $token) {
            $expired = $token->isExpired() ? ' (expired)' : '';
            $rows[] = [
                $token->getUser()->getUsername(),
                $token->getToken() . $expired,
                $token->isExpired() ? '-' : sprintf('http://localhost:8000/auth/%s/%s', $token->getUser()->getUsername(), $token->getToken()),
            ];
        }

        $io->table(['Username', 'Token', 'Login URL'], $rows);

        return Command::SUCCESS;
    }
}
