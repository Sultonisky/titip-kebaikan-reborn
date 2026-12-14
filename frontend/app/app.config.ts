const semanticColors = {
  primary: 'brand',
  secondary: 'blue',
  success: 'green',
  info: 'blue',
  warning: 'yellow',
  error: 'red',
  neutral: 'zinc'
} as const

export default defineAppConfig({
  ui: {
    colors: semanticColors
  }
})
