import { Chart } from "@b13-redirect-tracker/frappe-charts";

class RedirectStatisticsChart {
	chartElement = document.querySelector('#bJS_txRedirectTrackerChart');
	dimensionChartsContainer = document.querySelector('#bJS_txRedirectTrackerDimensionCharts');
	chart = null;
	dimensionCharts = [];
	dataSets = document.querySelectorAll('.bJS_txRedirectTrackerDataSet');
	storageKey = 'txRedirectTracker_selectedDataSet';
	initialized = false;

	constructor() {
		if (this.chartElement) {
			this.dataSets.forEach(element => {
				element.addEventListener('click', () => {
					localStorage.setItem(this.storageKey, element.dataset.title);
					this.activatePeriod(element);
				});
			});

			this.initWhenVisible();
		}
	}

	initWhenVisible() {
		const observer = new IntersectionObserver((entries) => {
			for (const entry of entries) {
				if (entry.isIntersecting && entry.intersectionRect.width > 0 && !this.initialized) {
					this.initialized = true;
					observer.disconnect();
					this.activatePeriod(this.getInitialDataSet());
				}
			}
		});
		observer.observe(this.chartElement);
	}

	activatePeriod(element) {
		const data = JSON.parse(element.dataset.views);
		const type = element.dataset.type;
		const options = JSON.parse(element.dataset.options);

		// A new chart rather than update(): update() keeps the old title.
		this.initialiseChart(element.dataset.title, data, type, options);

		const dimensions = JSON.parse(element.dataset.dimensions || '[]');
		this.renderDimensionCharts(dimensions);
	}

	renderDimensionCharts(dimensions) {
		if (!this.dimensionChartsContainer) return;

		this.dimensionCharts = [];
		this.dimensionChartsContainer.innerHTML = '';

		if (dimensions.length === 0) return;

		const wrappers = dimensions.map(dim => {
			const wrapper = document.createElement('div');
			wrapper.style.overflow = 'hidden';
			this.dimensionChartsContainer.appendChild(wrapper);
			return { wrapper, dim };
		});

		// Defer chart creation so the grid has computed column widths
		requestAnimationFrame(() => {
			wrappers.forEach(({ wrapper, dim }) => {
				this.dimensionCharts.push(new Chart(wrapper, {
					title: dim.label,
					data: dim.data,
					type: 'pie',
					height: 200,
				}));
			});
		});
	}

	getInitialDataSet() {
		const savedTitle = localStorage.getItem(this.storageKey);
		if (savedTitle) {
			for (const element of this.dataSets) {
				if (element.dataset.title === savedTitle) {
					return element;
				}
			}
		}
		return this.dataSets.item(0);
	}

	initialiseChart(title, data, type, options) {
		this.chart = new Chart(this.chartElement, {
			title,
			data,
			type,
			barOptions: options.barOptions,
			height: 250,
		});
	}
}

export default new RedirectStatisticsChart();
