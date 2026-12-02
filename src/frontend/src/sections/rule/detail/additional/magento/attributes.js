import React, { useState } from 'react';
import PropTypes from 'prop-types';
import {
  Table, TableHead, TableRow, TableCell, TableBody
} from '@mui/material';
import {
  useRuleAdditions,
  useRuleAdditionsDispatch,
} from 'src/contexts/rule/rule-additions-context';
import Toolbar from 'src/sections/rule/detail/additional/toolbar';
import { MagentoAttributeRule } from './attribute/rule';
import { findAddition, removeAddition, upsertAddition } from './additions';

export function MagentoAttributeSetting(props) {
  const { data } = props;
  const dispatch = useRuleAdditionsDispatch();
  const ruleAdditions = useRuleAdditions();
  const [searchQuery, setSearchQuery] = useState('');
  const [searchOptions, setSearchOptions] = useState([
    { value: 'attribute_code', label: 'Attribute', isSelected: true },
    { value: 'backend_type', label: 'Backend Type' },
    { value: 'entity_type_code', label: 'Entity' },
  ]);

  const handleChange = (attribute, rule) => {
    dispatch({
      type: 'update',
      payload: upsertAddition(ruleAdditions, attribute, rule),
    });
  };

  const handleReset = (attribute) => {
    dispatch({
      type: 'update',
      payload: removeAddition(ruleAdditions, attribute),
    });
  };

  const getAddition = (attribute) => findAddition(ruleAdditions, attribute);
  const getSelectedSearchOption = () => searchOptions.find((searchOption) => searchOption.isSelected);
  const searchBy = getSelectedSearchOption()?.value;

  return (
    <div className="flex flex-col w-full">
      <Toolbar
        setSearchQuery={setSearchQuery}
        searchOptions={searchOptions}
        setSearchOptions={setSearchOptions}
        getSelectedSearchOption={getSelectedSearchOption}
      />

      <Table
        stickyHeader
        aria-label="sticky table"
        className="table-0"
      >
        <TableHead>
          <TableRow>
            <TableCell>Attribute</TableCell>
            <TableCell>Backend Type</TableCell>
            <TableCell>Type</TableCell>
            <TableCell>Rule</TableCell>
          </TableRow>
        </TableHead>

        <TableBody>
          {data.eav_attributes.map((attribute, index) => {
            const searchColumn = attribute[searchBy];

            if (searchQuery && searchColumn && !searchColumn.includes(searchQuery)) {
              return null;
            }

            return (
              <TableRow
                key={index}
                hover
              >
                <TableCell>{attribute.attribute_code}</TableCell>
                <TableCell>{attribute.backend_type}</TableCell>
                <TableCell>{attribute.entity_type_code}</TableCell>
                <TableCell className="w-[50%]">
                  <MagentoAttributeRule
                    attribute={attribute}
                    onUpdate={handleChange}
                    onReset={handleReset}
                    attributeRule={getAddition(attribute)}
                  />
                </TableCell>
              </TableRow>
            );
          })}
        </TableBody>
      </Table>
    </div>
  );
}

MagentoAttributeSetting.propTypes = {
  // eslint-disable-next-line react/forbid-prop-types
  data: PropTypes.object,
};
