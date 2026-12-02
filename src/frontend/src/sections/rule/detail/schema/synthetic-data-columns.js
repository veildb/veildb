import React, { useEffect, useState } from 'react';
import PropTypes from 'prop-types';
import { Alert, Chip, Typography } from '@mui/material';
import { useRules, useRulesDispatch } from 'src/contexts/rule/rule-context';
import { MethodDropdown } from './column/method-dropdown';
import { ColumnFakeConfiguration } from './column/column-fake-configuration';
import { ColumnConfiguration } from './column/column-configuration';

function SyntheticDataRow({
  columnName, columnMeta, columnRule, tableSchema, onUpdate,
}) {
  const [rowMethod, setRowMethod] = useState(columnRule?.method ?? '');
  const isRequired = !columnMeta?.nullable;
  const rowData = { ...(columnRule ?? {}), name: columnName };

  const handleUpdate = (field, value, row) => {
    const newMethod = field === 'method' ? value : rowMethod;
    if (field === 'method') setRowMethod(value);
    onUpdate(field, value, newMethod);
  };

  return (
    <div className="card !p-0">
      <div className="flex gap-3 justify-between items-center bg-dbm-color-primary-light px-4 py-2 rounded-t-lg">
        <div className="flex items-center gap-2">
          <Typography className="!text-dbm-color-white" variant="h5">
            {columnName}
          </Typography>
          {isRequired ? (
            <Chip label="Required" size="small" sx={{ bgcolor: '#E64444', color: '#fff', height: 20, fontSize: 11 }} />
          ) : (
            <Chip label="Nullable" size="small" sx={{ bgcolor: '#E1A852', color: '#fff', height: 20, fontSize: 11 }} />
          )}
        </div>
        {columnMeta?.type && (
          <Typography className="!text-dbm-color-white opacity-70" variant="caption">
            {columnMeta.type}
          </Typography>
        )}
      </div>
      <div className="p-4">
        <div className="flex items-start gap-6">
          <MethodDropdown
            row={rowData}
            onUpdate={handleUpdate}
            rowMethod={rowMethod}
            setRowMethod={setRowMethod}
            tableSchema={tableSchema}
          />
          {rowMethod === 'fake' && (
            <ColumnFakeConfiguration
              row={rowData}
              onUpdate={handleUpdate}
              tableSchema={tableSchema}
            />
          )}
          {rowMethod === 'update' && (
            <ColumnConfiguration
              row={rowData}
              onUpdate={handleUpdate}
            />
          )}
          {!rowMethod && (
            <div className="w-full">
              <Typography className="font-medium p-4" variant="caption">Select method</Typography>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}

SyntheticDataRow.propTypes = {
  columnName: PropTypes.string.isRequired,
  // eslint-disable-next-line react/forbid-prop-types
  columnMeta: PropTypes.object,
  // eslint-disable-next-line react/forbid-prop-types
  columnRule: PropTypes.object,
  // eslint-disable-next-line react/forbid-prop-types
  tableSchema: PropTypes.object,
  onUpdate: PropTypes.func.isRequired,
};

export function SyntheticDataColumns({ tableSchema, selectedTable }) {
  const rules = useRules();
  const dispatch = useRulesDispatch();
  const ruleForTable = rules.find((r) => r.table === selectedTable) ?? { columns: [] };

  const fkParentTables = Object.entries(tableSchema)
    .filter(([, meta]) => meta?.foreign_key?.foreign_table)
    .map(([, meta]) => meta.foreign_key.foreign_table)
    .filter((v, i, arr) => arr.indexOf(v) === i);

  useEffect(() => {
    fkParentTables.forEach((parentTable) => {
      const parentRule = rules.find((r) => r.table === parentTable);
      if (!parentRule || (parentRule.status !== 'ready' && parentRule.status !== 'action_required')) {
        dispatch({
          type: 'updateStatus',
          status: 'action_required',
          table: parentTable,
        });
      }
    });
  // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [selectedTable]);

  const configurableColumns = Object.entries(tableSchema).filter(
    ([, meta]) => !meta?.primary_key && !meta?.foreign_key,
  );

  const getColumnRule = (columnName) => ruleForTable.columns?.find((c) => c.name === columnName);

  const handleUpdate = (columnName, columnMeta, field, value, currentMethod) => {
    const index = `${selectedTable}_synth_${columnName}`;
    if (field === 'method' && value === '') {
      dispatch({ type: 'deleteColumn', index, table: selectedTable });
      return;
    }

    const existingRule = getColumnRule(columnName);
    const nullable = !!columnMeta?.nullable;
    dispatch({
      type: 'updateColumn',
      index,
      columnName,
      method: field === 'method' ? value : (existingRule?.method ?? currentMethod ?? ''),
      value: {
        ...(field !== 'method' ? { [field]: value } : {}),
        nullable,
      },
      table: selectedTable,
    });
  };

  return (
    <div className="flex flex-col gap-4">
      {fkParentTables.length > 0 && (
        <Alert severity="warning" className="!mb-2">
          Table
          {' '}
          <strong>{selectedTable}</strong>
          {' '}
          has foreign key dependencies on:
          {' '}
          <strong>{fkParentTables.join(', ')}</strong>
          . These parent tables have been marked as
          {' '}
          <strong>action required</strong>
          {' '}
          — configure them before generating data for this table.
        </Alert>
      )}

      {configurableColumns.length === 0 && (
        <Typography variant="caption" className="p-4">
          No configurable columns found (all columns are primary keys or foreign keys).
        </Typography>
      )}

      {configurableColumns.map(([columnName, columnMeta]) => (
        <SyntheticDataRow
          key={columnName}
          columnName={columnName}
          columnMeta={columnMeta}
          columnRule={getColumnRule(columnName)}
          tableSchema={tableSchema}
          onUpdate={(field, value, currentMethod) => handleUpdate(columnName, columnMeta, field, value, currentMethod)}
        />
      ))}
    </div>
  );
}

SyntheticDataColumns.propTypes = {
  // eslint-disable-next-line react/forbid-prop-types
  tableSchema: PropTypes.object.isRequired,
  selectedTable: PropTypes.string.isRequired,
};
