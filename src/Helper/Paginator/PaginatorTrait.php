<?php

namespace App\Helper\Paginator;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\Request;

trait PaginatorTrait
{
    /**
     * Get pagination options from request.
     */
    protected function getPaginatorOptions(
        Request $request,
        #[Autowire('%env(LIST_LIMIT)%')]
        int $listLimit,
    ): PaginatorOptions {
        /** @var array{page?: string, limit?: string, order?: string, orderDir?: string, criteria?: array<string, string>} $options */
        $options = $this->getPaginatorOptionsBag($request)->all('paginatorOptions');

        // A page or limit below 1 makes a negative OFFSET or LIMIT, which the database rejects.
        // 100 is the largest option of the limit dropdown.
        return new PaginatorOptions()
            ->setPage(
                !\in_array($options['page'] ?? '', ['', '0'], true)
                    ? max(1, (int) $options['page']) : 1
            )
            ->setLimit(
                !\in_array($options['limit'] ?? '', ['', '0'], true)
                    ? min(100, max(1, (int) $options['limit'])) : $listLimit
            )
            ->setOrder(
                !\in_array($options['order'] ?? '', ['', '0'], true)
                    ? $options['order'] : 'id'
            )
            ->setOrderDir(
                !\in_array($options['orderDir'] ?? '', ['', '0'], true)
                    ? $options['orderDir'] : 'ASC'
            )
            ->setCriteria($options['criteria'] ?? []);
    }

    /**
     * @return InputBag<string|int|float|bool|null>
     */
    private function getPaginatorOptionsBag(Request $request): InputBag
    {
        return $request->isMethod('POST') ? $request->request : $request->query;
    }
}
