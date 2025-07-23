<?php

namespace App\Http\Controllers;

use App\Http\Controllers\ApiController;
use Illuminate\Http\Request;
use App\Models\Company;

class CompanyController extends ApiController
{
    public function all_companies(Request $request)
    {
        $companies = Company::query();
        $companies->whereHas('company_systems', function ($company_systems) use ($request) {
            $company_systems->where('system_id', $request->header('x-system_id'))->where('status', self::ACTIVE);
        });
        $companies->where('status', self::ACTIVE)->orderBy('name', 'ASC');

        $struct = $this->getStruct($companies->get());

        return $this->returnMany("Consulta realizada con éxito.", 200, $struct['data'], $struct['metadata']);
    }
}
