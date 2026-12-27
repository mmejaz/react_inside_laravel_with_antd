<?php

namespace App\Http\Controllers;

use App\Http\Requests\ModuleListRequest;
use App\Http\Resources\ModuleResource;
use App\Models\Module;
use App\Services\ModuleLookupService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** The Module Lookups page: shows or hides the modules of every portal. */
class ModuleController extends Controller
{
    public function __construct(private ModuleLookupService $modules)
    {
        $this->authorizeResource(Module::class, 'module');
    }

    public function index(ModuleListRequest $request): AnonymousResourceCollection
    {
        return ModuleResource::collection($this->modules->list($request->validated()));
    }

    public function show(Module $module): ModuleResource
    {
        return ModuleResource::make($module);
    }

    public function reveal(Module $module): ModuleResource
    {
        return ModuleResource::make($this->modules->setHidden($module, false))
            ->additional(['message' => "{$module->label} is shown in {$module->portal->name}."]);
    }

    public function hide(Module $module): ModuleResource
    {
        return ModuleResource::make($this->modules->setHidden($module, true))
            ->additional(['message' => "{$module->label} is hidden in {$module->portal->name}."]);
    }
}
