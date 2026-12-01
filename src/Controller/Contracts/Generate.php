<?php

declare(strict_types=1);

namespace App\Controller\Contracts;

use App\Controller\BaseController;
use App\Entity\Contract;
use App\Service\ContractTemplateHelper;
use Knp\Bundle\SnappyBundle\Snappy\Response\PdfResponse;
use Knp\Snappy\Pdf;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @see \App\Tests\Controller\Contracts\GenerateTest
 */
#[IsGranted('ROLE_ADMIN')]
#[Route(path: '/contracts/generate/{id}', name: 'contracts_generate', requirements: ['id' => '\d+'], methods: ['GET'])]
class Generate extends BaseController
{
    public function __construct(
        private readonly Pdf $pdf,
        private readonly ContractTemplateHelper $templateHelper,
        private readonly ClockInterface $clock,
    ) {
    }

    public function __invoke(Contract $contract): PdfResponse
    {
        $html = '<style>table { width: 100% !important; min-width: unset !important; }</style>'
            .$this->templateHelper->replaceContent($contract);

        return new PdfResponse(
            $this->pdf->getOutputFromHtml(
                $html,
                ['encoding' => 'utf-8']
            ),
            \sprintf(
                'contrato-local-%d-%s.pdf',
                $contract->getStoreNumber(),
                $this->clock->now()->format('Y-m-d')
            )
        );
    }
}
