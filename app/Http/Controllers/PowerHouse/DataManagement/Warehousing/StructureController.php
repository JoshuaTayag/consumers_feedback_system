<?php

namespace App\Http\Controllers\PowerHouse\DataManagement\Warehousing;

use App\Http\Controllers\Controller;
use App\Http\Requests\PowerHouse\DataManagement\StructureRequest;
use App\Models\DataManagement\Structure;
use App\Services\DataManagement\StructureItemList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StructureController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:structure-list|structure-create|structure-edit|structure-delete', ['only' => ['index']]);
        $this->middleware('permission:structure-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:structure-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:structure-delete', ['only' => ['destroy']]);
    }

    public function index(): View
    {
        $structures = Structure::withCount('structureItems')->orderByDesc('id')->paginate(10);

        return view('power_house.warehousing.data_management.structure.index', compact('structures'));
    }

    public function create(Request $request): View
    {
        $structureItemList = StructureItemList::forDraftOf($request->user()->id);

        return view('power_house.warehousing.data_management.structure.create', [
            'structure' => null,
            'structureItems' => $structureItemList->items(),
        ]);
    }

    public function store(StructureRequest $request): RedirectResponse
    {
        StructureItemList::createStructureFromDraft($request->validated(), $request->user()->id);

        return redirect()->route('structure.index')->with('success', 'Record Successfully Created!');
    }

    public function edit(Structure $structure): View
    {
        return view('power_house.warehousing.data_management.structure.edit', [
            'structure' => $structure,
            'structureItems' => StructureItemList::forStructure($structure)->items(),
        ]);
    }

    public function update(StructureRequest $request, Structure $structure): RedirectResponse
    {
        $structure->update($request->validated());

        return redirect()->route('structure.index')->with('success', 'Record Successfully Updated!');
    }

    public function destroy(Structure $structure): RedirectResponse
    {
        DB::transaction(function () use ($structure) {
            $structure->structureItems()->delete();
            $structure->delete();
        });

        return redirect()->route('structure.index')->with('success', 'Record Successfully Deleted!');
    }
}
