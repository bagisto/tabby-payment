<?php

namespace Webkul\TabbyPayment\DataGrids\Admin;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Webkul\DataGrid\DataGrid;

class WebhooksDataGrid extends DataGrid
{
    /**
     * Primary column.
     *
     * The base class defaults to `id`, which this grid does not select. It is
     * also what the grid sorts by and what the front end keys each row on, so
     * it has to name a column that is actually in the result set.
     *
     * @var string
     */
    protected $primaryColumn = 'webhook_id';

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
            'type' => 'string',
            'searchable' => false,
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'code',
            'label' => trans('tabbypayment::app.admin.webhook.datagrid.code'),
            'type' => 'string',
            'searchable' => false,
            'filterable' => false,
            'sortable' => false,
        ]);

        $this->addColumn([
            'index' => 'url',
            'label' => trans('tabbypayment::app.admin.webhook.datagrid.url'),
            'type' => 'string',
            'searchable' => false,
            'filterable' => false,
            'sortable' => false,
        ]);

        $this->addColumn([
            'index' => 'is_test',
            'label' => trans('tabbypayment::app.admin.webhook.datagrid.env-status'),
            'type' => 'boolean',
            'searchable' => false,
            'filterable' => false,
            'sortable' => false,
            'closure' => function ($row) {
                if ($row->is_test) {
                    return '<p class="label-pending">'.trans('tabbypayment::app.admin.webhook.datagrid.test').'</p>';
                }

                return '<p class="label-active">'.trans('tabbypayment::app.admin.webhook.datagrid.production').'</p>';
            },
        ]);

        $this->addColumn([
            'index' => 'created_at',
            'label' => trans('tabbypayment::app.admin.webhook.datagrid.created-at'),
            'type' => 'datetime',
            'searchable' => false,
            'filterable' => false,
            'sortable' => false,
        ]);
    }
}
