// Schema may report arrays in SQL notation (text[]) while fakers declare PostgreSQL's internal one (_text).
export const normalizeColumnType = (type) => {
  if (type && type.endsWith('[]')) return `_${type.slice(0, -2)}`;
  return type;
};

// Without a known column type every faker is offered.
export const getFakersForColumnType = (fakers, type) => {
  const normalized = normalizeColumnType(type);
  if (!normalized) return fakers ?? [];

  return (fakers ?? []).filter((faker) => faker.field_types.includes(normalized));
};
