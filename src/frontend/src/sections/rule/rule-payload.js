const isCompleteCondition = (condition) => condition.operator && condition.column && condition.value;

// The backend builds SQL from every condition it receives and fails on an empty operator,
// so half-filled conditions from the editor must never be sent.
const completeConditions = (conditions) => conditions?.filter(isCompleteCondition);

export const purifyRules = (rules) => rules.map((rule) => {
  const columns = rule.columns.map((column) => ({
    ...column,
    conditions: completeConditions(column.conditions),
  }));

  const purified = { ...rule, columns };
  if (rule.conditions) {
    purified.conditions = completeConditions(rule.conditions);
  }

  return purified;
});
