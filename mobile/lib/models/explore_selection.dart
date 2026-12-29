/// A home-screen shortcut carries the exact server filter slug into Explore.
/// An empty selection opens all destinations without a filter.
class ExploreSelection {
  const ExploreSelection({
    this.city = '',
    this.type = '',
    this.category = '',
    this.focusSearch = false,
  });

  final String city, type, category;
  final bool focusSearch;
}
