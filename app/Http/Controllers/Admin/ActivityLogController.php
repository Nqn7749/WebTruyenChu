<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Support\ListQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        // Chỉ lọc theo action khi giá trị là chuỗi: ?action[]=x làm
        // $request->string('action') ném lỗi "Array to string
        // conversion" → 500 (V2). Array thì bỏ qua filter.
        $action = is_string($request->query('action')) ? $request->query('action') : '';
        $term = ListQuery::term($request);
        $sort = ListQuery::choice($request, 'sort', ['newest', 'oldest'], 'newest');

        $query = AdminActivityLog::query()
            ->with('admin')
            ->when($action !== '', fn ($q) => $q->where('action', $action));

        if ($term !== '') {
            $query->where(function ($group) use ($term) {
                ListQuery::whereContains($group, ['description', 'action', 'ip_address'], $term);
                $group->orWhereHas('admin', fn ($admin) => ListQuery::whereContains($admin, ['name', 'username'], $term));
            });
        }

        $query->orderBy('id', $sort === 'oldest' ? 'asc' : 'desc');

        $logs = $query->paginate(30)->withQueryString();
        $actions = AdminActivityLog::query()->distinct()->orderBy('action')->pluck('action', 'action')->all();
        $active = $term !== '' || $action !== '' || $sort !== 'newest';

        return view('admin.activity-logs.index', compact('logs', 'term', 'action', 'actions', 'sort', 'active'));
    }
}
