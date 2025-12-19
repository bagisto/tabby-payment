<?php

namespace Webkul\TabbyPayment\DataGrids\Admin;

use Illuminate\Support\Facades\DB;
use Webkul\DataGrid\DataGrid;

class WebhooksDataGrid extends DataGrid
{
  
    /**
     * Prepare query builder.
     *
     * @return \Illuminate\Database\Query\Builder
     */
    public function prepareQueryBuilder()
    {
        $queryBuilder = DB::table('tabby_webhooks')
            ->addSelect(
                'webhook_id',
                'code',
                'url',
                'is_test',
                'created_at',
            );

        return $queryBuilder;
    }

    /**
     * Add columns.
     *
     * @return void
     */
    public function prepareColumns()
    {
        $this->addColumn([
            'index'      => 'webhook_id',
            'label'      => trans('tabbypayment::app.admin.webhook.datagrid.id'),
            'type'       => 'integer',
            'searchable' => false,
            'filterable' => true,
            'sortable'   => true,
        ]);

        $this->addColumn([
            'index'      => 'url',
            'label'      => trans('tabbypayment::app.admin.webhook.datagrid.url'),
            'type'       => 'text',
            'searchable' => false,
            'filterable' => false,
            'sortable'   => false,
        ]);

        $this->addColumn([
            'index'      => 'is_test',
            'label'      => trans('tabbypayment::app.admin.webhook.datagrid.env_status'),
            'type'       => 'text',
            'searchable' => false,
            'filterable' => false,
            'sortable'   => false,
            'closure'    => function ($row) {
                if ($row->is_test) {
                    return '<a href="#" class="text-yellow-600 cursor-pointer hover:underline">Test URL<a>';
                } else {
                    return '<a href="#" class="text-blue-600 cursor-pointer hover:underline">Live URL<a>';
                }
            },
        ]);

        $this->addColumn([
            'index'      => 'created_at',
            'label'      => trans('tabbypayment::app.admin.webhook.datagrid.created_at'),
            'type'       => 'text',
            'searchable' => false,
            'filterable' => false,
            'sortable'   => false,
        ]);

    }

    /**
     * Prepare actions.
     *
     * @return void
     */
    public function prepareActions()
    {
        // $this->addAction([
        //     'index'  => 'delete',
        //     'icon'   => 'icon-delete',
        //     'title'  => trans('data_transfer::app.admin.settings.webhook.datagrid.delete'),
        //     'method' => 'DELETE',
        //     'url'    => function ($row) {
        //         return route('admin.settings.data_transfer.imports.delete', $row->id);
        //     },
        // ]);
       
    }

    /**
     * Prepare mass actions.
     *
     * @return void
     */
    public function prepareMassActions()
    {
        // if (bouncer()->hasPermission('settings.data_transfer.imports.delete')) {
        //     $this->addMassAction([
        //         'title'  => trans('data_transfer::app.admin.settings.webhook.datagrid.delete'),
        //         'method' => 'POST',
        //         'url'    => route('admin.settings.data_transfer.imports.mass_delete'),
        //     ]);
        // }
    }
}
