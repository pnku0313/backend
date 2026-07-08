<?php
// app/Traits/CommonPaginationTrait.php

namespace App\Traits;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

trait CommonPaginationTrait
{
    /**
     * Paginate a collection.
     *
     * @param \Illuminate\Support\Collection $items
     * @param int $perPage
     * @param int $currentPage
     * @param array $options
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public function paginate(Collection $items, $perPage = 15, $currentPage = null, $options = [])
    {
        $currentPage = $currentPage ?: LengthAwarePaginator::resolveCurrentPage();

        $paginator = new LengthAwarePaginator(
            $items->forPage($currentPage, $perPage),
            $items->count(),
            $perPage,
            $currentPage,
            $options
        );

        return $paginator->withPath('');
    }
}




?>
