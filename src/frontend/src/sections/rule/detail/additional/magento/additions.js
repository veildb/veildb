// Magento reuses attribute codes across entity types (e.g. `name` on products and categories),
// so an attribute is only identified by code + entity type together.
const isSameAttribute = (addition, attribute) => addition.attribute_code === attribute.attribute_code
  && addition.entity_type_code === attribute.entity_type_code;

export const findAddition = (additions, attribute) => additions.find(
  (addition) => isSameAttribute(addition, attribute),
);

export const upsertAddition = (additions, attribute, { method, value }) => {
  if (!findAddition(additions, attribute)) {
    return [
      ...additions,
      {
        attribute_code: attribute.attribute_code,
        entity_type_code: attribute.entity_type_code,
        method,
        value,
      },
    ];
  }

  return additions.map((addition) => (
    isSameAttribute(addition, attribute) ? { ...addition, method, value } : addition
  ));
};

export const removeAddition = (additions, attribute) => additions.filter(
  (addition) => !isSameAttribute(addition, attribute),
);
