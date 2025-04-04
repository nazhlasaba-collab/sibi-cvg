<?php

namespace App\Http\Traits;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Pagination\LengthAwarePaginator;

trait ResponseTrait
{
    public function returnOne($message, $code, $data = null)
    {
        return response()->json([
            'message' => $message,
            'code' => $code,
            'data' => $data,
        ]);
    }

    public function returnMany($message, $code, $data = null, $metadata = null)
    {

        return response()->json([
            'message' => $message,
            'code' => $code,
            'data' => $data,
            'metadata' => $metadata,
        ]);
    }

    protected function searchData(Collection $collection, $transformer)
    {
        if (request()->has('search')) {
            $collection = $collection->where('name', 'ILIKE', "%%");
        }
        return $collection;
    }

    protected function paginate(Collection $collection)
    {
        $rules = [
            'per_page' => 'integer|min:2'
        ];

        Validator::validate(request()->all(), $rules);

        $page = LengthAwarePaginator::resolveCurrentPage();

        $perPage = 10;
        if (request()->has('per_page')) {
            $perPage = (int) request()->per_page;

            $perPage = ($perPage > 100) ? 100 : $perPage;
        }

        $results = $collection->slice(($page - 1) * $perPage, $perPage)->values();

        $paginated = new LengthAwarePaginator($results, $collection->count(), $perPage, $page, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
        ]);

        $paginated->appends(request()->all());

        return $paginated;
    }
}
