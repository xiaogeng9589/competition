<?php

namespace App\Http\Middleware;

use App\Models\Clinic\ClinicInfo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveClinicContext
{
    /**
     * Resolve current clinic context from X-Clinic-Id.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('sanctum');
        $clinicId = (int) $request->header('X-Clinic-Id', 0);

        if (!$user || $clinicId <= 0) {
            return $next($request);
        }

        if (!$user->canAccessClinic($clinicId)) {
            return response()->json([
                'code' => 403,
                'msg' => '无权限访问该诊所',
                'data' => null,
            ], 403);
        }

        $clinic = ClinicInfo::query()->find($clinicId);
        if (!$clinic) {
            return response()->json([
                'code' => 404,
                'msg' => '诊所不存在',
                'data' => null,
            ], 404);
        }

        // Keep existing controllers compatible: most of them read $user->clinic_id.
        $user->setAttribute('clinic_id', $clinicId);
        $user->setRelation('clinic', $clinic);
        $request->attributes->set('current_clinic_id', $clinicId);

        return $next($request);
    }
}
