<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DatabaseBrowser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Panel "Basis Data" MySQL: daftar tabel, telusuri isi lewat query builder,
 * dan unduh cadangan .sql. Tidak ada eksekusi SQL bebas dari browser.
 */
class DatabaseController extends Controller
{
    public function __construct(private readonly DatabaseBrowser $browser)
    {
    }

    public function index()
    {
        return view('admin.database.index', $this->context() + [
            'tables' => $this->browser->tables(),
        ]);
    }

    public function browse(Request $request, string $table)
    {
        abort_unless($this->browser->hasTable($table), 404);

        $columns = $this->browser->columns($table);
        $names   = array_column($columns, 'name');

        $query = DB::table($table);

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($inner) use ($names, $search): void {
                foreach ($names as $name) {
                    $inner->orWhere($name, 'like', '%'.$search.'%');
                }
            });
        }

        $sort = (string) $request->input('sort');
        $sort = in_array($sort, $names, true) ? $sort : ($names[0] ?? null);

        if ($sort) {
            $query->orderBy($sort, $request->input('arah') === 'desc' ? 'desc' : 'asc');
        }

        return view('admin.database.browse', $this->context() + [
            'table'   => $table,
            'columns' => $columns,
            'rows'    => $query->paginate(config('zyura.pagination.panel'))->withQueryString(),
            'search'  => $request->input('q'),
            'sort'    => $sort,
            'arah'    => $request->input('arah') === 'desc' ? 'desc' : 'asc',
        ]);
    }

    public function export()
    {
        return response($this->browser->dump(), 200, [
            'Content-Type'        => 'application/sql; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="zyura01-'.now()->format('Ymd-His').'.sql"',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function context(): array
    {
        return [
            'driver'   => $this->browser->driver(),
            'database' => $this->browser->databaseName(),
            'host'     => $this->browser->host(),
        ];
    }
}
