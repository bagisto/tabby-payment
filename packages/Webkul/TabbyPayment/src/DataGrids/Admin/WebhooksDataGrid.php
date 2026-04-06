<?php

namespace Webkul\TabbyPayment\DataGrids\Admin;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Webkul\DataGrid\DataGrid;

class WebhooksDataGrid extends DataGrid
{
    /**
     * Prepare query builder.
     *
     * @return Builder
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
            'index' => 'webhook_id',
            'label' => trans('tabbypayment::app.admin.webhook.datagrid.id'),
            'type' => 'integer',
            'searchable' => false,
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'url',
            'label' => trans('tabbypayment::app.admin.webhook.datagrid.url'),
            'type' => 'text',
            'searchable' => false,
            'filterable' => false,
            'sortable' => false,
        ]);

        $this->addColumn([
            'index' => 'is_test',
            'label' => trans('tabbypayment::app.admin.webhook.datagrid.env_status'),
            'type' => 'text',
            'searchable' => false,
            'filterable' => false,
            'sortable' => false,
            'closure' => function ($row) {
                if ($row->is_test) {
                    return '<a href="#" class="text-yellow-600 cursor-pointer hover:underline">Test URL<a>';
                }
            },
        ]);

        $this->addColumn([
            'index' => 'created_at',
            'label' => trans('tabbypayment::app.admin.webhook.datagrid.created_at'),
            'type' => 'text',
            'searchable' => false,
            'filterable' => false,
            'sortable' => false,
        ]);

    }
}
