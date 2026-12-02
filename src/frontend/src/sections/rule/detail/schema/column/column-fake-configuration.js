import React from 'react';
import PropTypes from 'prop-types';
import {
  MenuItem,
  FormControl,
  Select,
  InputLabel,
} from '@mui/material';
import { useConfig } from 'src/contexts/config-context';
import { ColumnFakeRowProcessor } from './column-fake-row-processor';
import { getFakersForColumnType } from './column-type';

export function ColumnFakeConfiguration(props) {
  const {
    row,
    onUpdate,
    tableSchema
  } = props;

  const { ruleFakers: patterns } = useConfig();

  const getPatterns = () => (row.name ? getFakersForColumnType(patterns, tableSchema[row.name]?.type) : patterns);

  return (
    <div className="w-full max-w-[33%]">
      <FormControl
        variant="standard"
        className="select-0 w-full"
      >
        <InputLabel>Pattern</InputLabel>

        <Select
          displayEmpty
          label="Pattern"
          value={row.value ?? ''}
          onChange={(event) => onUpdate('value', event.target.value, row)}
        >
          <MenuItem
            value=""
          >
            Select pattern
          </MenuItem>

          {getPatterns().map((pattern) => (
            <MenuItem
              value={pattern.value}
              key={pattern.value}
            >
              {pattern.label}
            </MenuItem>
          ))}
        </Select>
      </FormControl>

      <ColumnFakeRowProcessor
        key={`${row.name + row.value}_processor`}
        row={row}
        onUpdate={onUpdate}
      />
    </div>
  );
}

ColumnFakeConfiguration.propTypes = {
  // eslint-disable-next-line react/forbid-prop-types
  row: PropTypes.object,
  onUpdate: PropTypes.func,
};
