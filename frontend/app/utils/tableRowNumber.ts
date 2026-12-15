/**
 * Display row number for server-paginated tables.
 * Ascending "No." continues 1…n across pages; descending "No." counts down from total.
 */
export function tableRowNumber(options: {
  index: number
  page: number
  perPage: number
  total: number
  sortBy: string
  sortDirection: 'asc' | 'desc'
}): number {
  const { index, page, perPage, total, sortBy, sortDirection } = options

  if (sortBy === 'number' && sortDirection === 'desc') {
    return Math.max(total - (page - 1) * perPage - index, 1)
  }

  return (page - 1) * perPage + index + 1
}
