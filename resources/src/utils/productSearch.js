// Same order as the POS price check: exact code first, then names starting with the text, then names containing it
export function searchRank(product, input) {
  const term = (input || "").trim().toLowerCase();
  const code = (product.code || "").toLowerCase();
  const main = (product.barcode || "").toLowerCase();
  const name = (product.name || "").toLowerCase();
  if (code === term || main === term) {
    return 0;
  }
  if (name.startsWith(term)) {
    return 1;
  }
  return 2;
}

// Comparator for Array.sort(); sort is stable, so ties keep their list order
export function byClosestMatch(input) {
  return (a, b) => searchRank(a, input) - searchRank(b, input);
}
