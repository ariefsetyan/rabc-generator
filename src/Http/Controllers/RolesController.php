<?php

namespace Arpro\RabcGenerator\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\roles;
use Yajra\DataTables\Facades\DataTables;
use RealRashid\SweetAlert\Facades\Alert;

class RolesController extends Controller
{
    public function index(Request $request)
    {
        if(session("success_message")){
            Alert::success('Success', 'Data Berhasil Disimpan');
        }
        if ($request->ajax()) {
            $data = \Spatie\Permission\Models\Role::select('*')->orderBy('created_at', 'desc');

            return Datatables::of($data)
                ->addIndexColumn()
                ->addColumn('action', function($row) {
                                    return  view('rabc-generator::roles.action',compact('row'))->render();
                                })
                ->rawColumns(['action'])
                ->make(true);
        }
        return view('rabc-generator::roles.index');
       }

    public function create()
    {
        return view('rabc-generator::roles.form');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);
        $data = [
            "name"=>$request->post('name'),
            "guard_name"=>'web',
        ];
        $roles = \Spatie\Permission\Models\Role::create($data);
        return redirect('roles')->withSuccessMessage('success_message');
    }

    public function show($id)
    {
        $roles = \Spatie\Permission\Models\Role::findOrFail($id);

        return view('rabc-generator::roles.show', compact('roles'));
    }

    public function edit($id)
    {
        // Blokir edit untuk admin
        if (auth()->user()->hasRole('admin')) {
            abort(403, 'Admin tidak memiliki akses untuk melakukan edit.');
        }

        $roles = \Spatie\Permission\Models\Role::findOrFail($id);

        return view('rabc-generator::roles.edit', compact('roles'));
    }

    public function update(Request $request, $id)
    {
        // Blokir update untuk admin
        if (auth()->user()->hasRole('admin')) {
            abort(403, 'Admin tidak memiliki akses untuk melakukan update.');
        }

        $roles = roles::find($id);

        $roles->update($request->all());

        return redirect('roles')->withSuccessMessage('success_message');
    }

    public function destroy(Request $request, $id)
    {
        $roles = roles::find($id);

        \Spatie\Permission\Models\Role::destroy($id);

        return back()->withSuccessMessage('success_message');
    }
}
