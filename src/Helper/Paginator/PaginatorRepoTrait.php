<?php

declare(strict_types=1);

namespace App\Helper\Paginator;

use Doctrine\ORM\Query;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;
use Doctrine\ORM\Tools\Pagination\Window;
use Doctrine\ORM\Tools\Pagination\WindowPage;

trait PaginatorRepoTrait
{
    /**
     * @param Query<mixed, mixed> $dql
     *
     * @return WindowPage<mixed>
     */
    public function paginate(
        Query $dql,
        int $page = 1,
        int $limit = 5,
    ): WindowPage {
        $paginator = new OffsetPaginator();

        return $paginator->paginate(
            $dql,
            Window::fromPageNumberAndSize(max(1, $page), max(1, $limit))
        );
    }
}
