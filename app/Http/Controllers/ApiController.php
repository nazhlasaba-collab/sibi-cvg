<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Traits\ResponseTrait;
use App\Models\SystemUser;
use Illuminate\Support\Facades\Validator;
use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ApiController extends Controller
{
	use ResponseTrait;

	public const ACTIVE = 'active';
	public const INACTIVE = 'inactive';
	public const ASC = 'asc';
	public const ALL = 'all';
	public const DESC = 'desc';
	public const ID = 'id';
	public const NAME = 'name';
	public const SUPER_ADMIN = 'super_admin';
	public const ADMIN = 'admin';
	public const ANALYST = 'analyst';
	public const USER = 'user';
	//SIBI
public const TECHNICIAN  = 'technician';
public const REALESTATE  = 'realestate';
public const INSPECTOR   = 'inspector';

	protected function getStruct($data)
	{
		if (request()->has('per_page')) {
			$data =  gettype($data) == "array" ? $this->paginate($data) : ($this->paginate($data))->toArray();

			$metadata = $data;

			unset($metadata['data']);

			return [
				'data' => $data["data"],
				'metadata' => $metadata,
			];
		}
		return [
			'data' => $data,
			'metadata' => [],
		];
	}

	protected function withSearch($data, $fields = ["name"])
	{
		if (request()->has('search')) {
			$search = strtolower(request()->search);
			$words = explode(' ', $search);

			$data = $data->where(function ($query) use ($words, $fields) {
				foreach ($words as $word) {
					if (strlen($word) >= 1) {
						$query->where(function ($subquery) use ($word, $fields) {
							foreach ($fields as $field) {
								$subquery->orWhere(DB::raw("LOWER($field)"), 'LIKE', "%{$word}%");
							}
						});
					}
				}
			});
		}

		return $data;
	}

	protected function withStatus($data, $status = self::ACTIVE)
	{

		if ($status == self::ACTIVE || $status == self::INACTIVE) {
			return $data->where('status', $status);
		}
		return $data;
	}

	protected function withSort($data, $sort_by = self::ID, $sort = self::ASC)
	{

		if ($sort == self::ASC || $sort == self::DESC) {
			return $data->orderBy($sort_by, $sort);
		}
		return $data;
	}

	protected function isTrue($value)
	{
		return filter_var($value, FILTER_VALIDATE_BOOLEAN) || strtolower($value) == 'active';
	}

	protected function user_token($token)
	{
		$token_array = explode("|", $token);
		$token_data = PersonalAccessToken::where("token", hash('sha256', $token_array[1]))->first();
		$system_user = SystemUser::where('id', $token_data->tokenable_id)->first();
		$user = User::where('id', $system_user->user_id)->first();

		return $user;
	}
  public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
    'fullname' => 'required|string|max:255',
    'name'     => 'required|string|max:255|unique:ambiente.users,name',
    'email'    => 'required|string|email|max:255|unique:ambiente.users,email',
    'password' => 'required|string|min:8|confirmed',
    'status'   => 'sometimes|in:active,inactive',
    'role'     => 'sometimes|string|exists:ambiente.roles,name',
]);

    if ($validator->fails()) {
        return $this->returnOne('Errores de validación', 422, $validator->errors());
    }

    try {
        DB::beginTransaction();

        // Sin auth, $request->user() es null → se guarda 'system'
        $createdBy = $request->user()?->name ?? 'system';

        $user = User::create([
            'fullname'          => $request->fullname,
            'name'              => $request->name,
            'email'             => $request->email,
            'password'          => $request->password,
            'status'            => $request->status ?? self::ACTIVE,
            'name_user_created' => $createdBy,
            'name_user_updated' => $createdBy,
        ]);

        if ($request->filled('role')) {
            $user->assignRole($request->role);
        }

        DB::commit();

        return $this->returnOne('Usuario creado exitosamente', 201, $user->fresh());

    } catch (\Exception $e) {
        DB::rollBack();
        return $this->returnOne('Error al crear el usuario: ' . $e->getMessage(), 500);
    }
}
}