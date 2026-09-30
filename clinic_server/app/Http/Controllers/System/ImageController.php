<?php

namespace App\Http\Controllers\System;
use App\Http\Controllers\Controller;

use App\Models\System\Image;
use App\Http\Requests\UploadRequest;
use App\Filters\IndexImageFilter;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageController extends Controller
{
    /**
     * 上传图片
     * @param UploadRequest $request
     * @return JsonResponse
     */
    public function upload(UploadRequest $request): JsonResponse
    {
        $user = $request->user('sanctum');

        if (!$request->hasFile('file')) {
            return $this->error('请选择要上传的文件', [], 400);
        }

        $file = $request->file('file');

        $path = $file->store('images', 'public');

        $image = Image::create([
            'name' => $file->getClientOriginalName(),
            'path' => $path,
            'url' => Storage::url($path),
            'size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'creator_id' => $user->id,
            'is_default' => false
        ]);

        return $this->created('图片上传成功', $image->toArray());
    }

    /**
     * 获取图片列表
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $query = Image::query()->orderBy('created_at', 'desc');

        // 应用过滤器
        $filter = new IndexImageFilter($query, $request->all());
        $query = $filter->apply();

        $images = $query->paginate($request->input('size', 20));

        return $this->paginateData($images, '获取图片列表成功');
    }

    /**
     * 设置默认头像
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function setDefault(Request $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');

        $image = Image::find($id);
        if (!$image) {
            return $this->error('图片不存在', [], 404);
        }

        Image::where('creator_id', $user->id)->update(['is_default' => false]);

        $image->update(['is_default' => true]);

        return $this->success('设置默认头像成功', $image->toArray());
    }

    /**
     * 删除图片
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $request->user('sanctum');

        $image = Image::find($id);
        if (!$image) {
            return $this->error('图片不存在', [], 404);
        }

        if ($image->creator_id !== $user->id) {
            return $this->error('无权限删除此图片', [], 403);
        }

        Storage::delete($image->path);

        $image->delete();

        return $this->success('图片删除成功');
    }
}
