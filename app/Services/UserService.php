<?php

namespace App\Services;

use App\Interfaces\UserInterface;
use App\Interfaces\UserServiceInterface;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class UserService implements UserServiceInterface
{
    public function __construct(protected UserInterface $userRepository) {}

    public function getDataTable(Request $request): JsonResponse
    {
        return DataTables::of($this->userRepository->getAllUsers($request))
            ->addIndexColumn()
            ->addColumn('branches', function (User $user): string {
                if ($user->hasAnyRole(['Super Admin', 'Admin'])) {
                    return '<span class="inline-block rounded-md bg-emerald-50 px-2 py-1 text-xs font-medium text-emerald-700">All branches</span>';
                }

                $branches = $user->branches
                    ->map(function ($branch): string {
                        return '<span class="inline-block rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 mr-1 mb-1">'
                            .e($branch->name)
                            .'</span>';
                    })
                    ->implode(' ');

                return $branches !== ''
                    ? $branches
                    : '<span class="text-xs text-gray-400">No branch assigned</span>';
            })
            ->addColumn('action', function (User $user): string {
                return '
                <div class="flex justify-end gap-2">

                    <button type="button"
                        class="edit-user rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100"
                        data-id="'.$user->id.'">
                        Edit
                    </button>

                    <button type="button"
                        class="delete-user rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100"
                        data-id="'.$user->id.'">
                        Delete
                    </button>

                </div>
            ';
            })
            ->rawColumns(['branches', 'action'])
            ->make(true);
    }
}
