<?php

declare(strict_types=1);

namespace Modules\Comment\Controllers;

use App\Foundation\Application;
use Cycle\Database\DatabaseProviderInterface;
use Witals\Framework\Http\AbstractController;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Public controller — thay thế legacy comment submit.
 * Route: POST /comment/post
 */
class CommentController extends AbstractController
{
    public function __construct(
        private readonly Application $app,
        private readonly DatabaseProviderInterface $dbal,
    ) {
    }

    public function post(Request $request): Response
    {
        $input = $request->input() ?? [];
        if (!is_array($input)) {
            $input = [];
        }
        $json = $request->getJson();
        if (is_array($json)) {
            $input = array_merge($input, $json);
        }

        $comment = trim((string) ($input['inputcomment'] ?? $input['comment'] ?? ''));
        if ($comment === '') {
            return Response::json(['error' => 'Vui lòng nhập nội dung'], 422);
        }

        try {
            $this->dbal->database()->insert('comments')->values([
                'body'        => $comment,
                'created_at'  => date('Y-m-d H:i:s'),
                'is_active'   => 0,
                'sort_order'  => 0,
                'author_name' => trim((string) ($input['inputname'] ?? $input['name'] ?? '')) ?: null,
                'email'       => trim((string) ($input['inputemail'] ?? $input['email'] ?? '')) ?: null,
                'phone'       => trim((string) ($input['inputphone'] ?? $input['phone'] ?? '')) ?: null,
                'parent_id'   => (int) ($input['parentid'] ?? 0) ?: null,
                'entity_type' => (string) ($input['table_name'] ?? 'product'),
                'entity_id'   => (int) ($input['id_value'] ?? $input['id_product'] ?? 0),
                'like_count'  => 0,
                'rating'      => (int) ($input['star_rate'] ?? 3),
                'moderated_by' => 0,
            ])->run();
        } catch (\Throwable $e) {
            return Response::json(['error' => 'Không thể gửi bình luận'], 500);
        }

        return Response::json(['status' => 'ok', 'message' => 'Đã gửi bình luận']);
    }
}