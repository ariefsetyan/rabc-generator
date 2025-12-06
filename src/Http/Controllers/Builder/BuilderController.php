<?php

namespace Arpro\RabcGenerator\Http\Controllers\Builder;

use Arpro\RabcGenerator\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RealRashid\SweetAlert\Facades\Alert;

class BuilderController extends Controller
{
    public function form()
    {
        $data = DB::table("information_schema.tables")->select('TABLE_NAME')->where('table_schema', env('DB_DATABASE'))->get();
        return view('rabc-generator::builder.form', compact('data'));
    }

    public function generate(Request $request)
    {
        try {
            $request->validate([
                'table_name' => 'required'
            ]);
            $tableName = ucfirst($request->input('table_name'));
            $resp = Artisan::call('crud:generator', ["name" => $tableName]);
            if ($resp === 0) {
                Alert::success('Generate', 'Generate is successfully.');
            } else {
                Alert::error('Error', 'Generate is unsuccessfully.');
            }
        } catch (\Exception $e) {
            // Handle error
            Alert::error('Error', 'Terjadi kesalahan ' . $e->getMessage());
        }
        return redirect()->route('builder.form');
    }

    public function formjs()
    {
        $data = DB::table("information_schema.tables")->select('TABLE_NAME')->where('table_schema', env('DB_DATABASE'))->get();
        return view('rabc-generator::builder.form2', compact('data'));
    }

    public function generatejs(Request $request)
    {
        try {
            $request->validate([
                'table_name' => 'required'
            ]);
            $tableName = ucfirst($request->input('table_name'));
            $resp = Artisan::call('crud:builder-js-generator', ["name" => $tableName]);
            if ($resp === 0) {
                Alert::success('Generate', 'Generate is successfully.');
            } else {
                Alert::error('Error', 'Generate is unsuccessfully.');
            }
        } catch (\Exception $e) {
            // Handle error
            Alert::error('Error', 'Terjadi kesalahan ' . $e->getMessage());
        }
        return redirect()->route('generate.form');
    }
}

