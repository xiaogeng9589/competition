<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Workspace\WorkspaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function __construct(private readonly WorkspaceService $workspaces) {}

    public function index(Request $request): JsonResponse
    {
        $context = $request->attributes->get('workspace_context');

        return $this->success('获取工作空间成功', $this->workspaces->snapshot($request->user('sanctum'), $context));
    }

}
